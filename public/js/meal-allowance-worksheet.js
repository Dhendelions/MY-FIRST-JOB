/**
 * Dadhen Mandiri — Workspace Uang Makan Controller (Alpine.js)
 *
 * Manages cell selection, price formatting/parsing, instant optimistic UI updates,
 * batched Livewire persistence with drain-loop & timeout protection, conflict
 * handling, and Echo/Reverb real-time synchronization without stale DOM state.
 */
(function (window) {
    'use strict';

    const COL_ORDER = ['A', 'B', 'C', 'D'];
    const FIELD_BY_COL = {
        A: 'purchase_date',
        B: 'item_name',
        C: 'quantity_kg',
        D: 'price',
    };
    const COL_BY_FIELD = {
        purchase_date: 'A',
        item_name: 'B',
        quantity_kg: 'C',
        price: 'D',
    };

    function formatIdNumber(num) {
        return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(num);
    }

    function normalizePriceString(raw) {
        let val = String(raw ?? '').replace(/[\s\u00A0]+/g, '').trim();
        if (val === '') return '';

        val = val.replace(/^(?:rp\.?|idr)+/i, '');
        val = val.replace(/(?<=\d)(?:,|\/)?-+$/, '');
        if (val === '') return '';

        if (val.includes(',')) {
            if (!val.includes('.') && /^\d{1,3}(?:,\d{3})+$/.test(val)) {
                return val.replace(/,/g, '');
            }
            val = val.replace(/\./g, '').replace(',', '.');
            return val;
        }

        const dotCount = (val.match(/\./g) || []).length;
        if (dotCount === 1) {
            const decLen = val.slice(val.lastIndexOf('.') + 1).length;
            if (decLen !== 2) {
                val = val.replace(/\./g, '');
            }
        } else if (dotCount > 1) {
            val = val.replace(/\./g, '');
        }
        return val;
    }

    function parsePriceNumeric(raw) {
        const normalized = normalizePriceString(raw);
        if (normalized === '') return null;
        if (!/^-?\d+(?:\.\d+)?$/.test(normalized)) return NaN;
        return Number(normalized);
    }

    function formatPriceCellDisplay(raw) {
        if (raw === null || raw === undefined || String(raw).trim() === '') return '';
        const parsed = parsePriceNumeric(raw);
        if (parsed === null) return '';
        if (Number.isNaN(parsed)) return String(raw);
        return 'Rp ' + formatIdNumber(parsed);
    }

    window.mealAllowanceWorkspaceController = function ($wire, config) {
        const cfg = config || {};
        return {
            isLocked: !!cfg.isLocked,
            workspaceId: Number(cfg.workspaceId || 0),
            saveUrl: cfg.saveUrl ? String(cfg.saveUrl) : '',
            channelName: String(cfg.channelName || ('meal-allowance.workspace.' + Number(cfg.workspaceId || 0))),
            deleteConfirmMessage: String(cfg.deleteConfirmMessage || 'Hapus baris ini beserta seluruh datanya secara permanen?'),
            cellVersions: Object.assign({}, cfg.cellVersions || {}),
            cellsMap: {},
            tableTotals: {},
            activeCoord: 'A1',
            activeValue: 'TANGGAL',
            originalValue: 'TANGGAL',
            selectedIndex: null,
            selectedField: null,
            selectedTableId: null,
            selectedExpectedVersion: null,
            isFormulaFocused: false,
            canEdit: false,
            saveState: 'saved',
            saveMessage: '',
            savePromise: null,
            activeFlushPromise: null,
            pendingChanges: {},
            failedInvalidChanges: {},
            saveTimer: null,
            isRowMutation: false,
            collabChannel: null,
            collabUnsubStatus: null,
            realtimeState: 'idle',
            onlineMembers: [],
            remoteEditors: {},
            remoteTypingSummary: '',
            typingClearTimer: null,
            pendingRemoteRefresh: false,
            morphListener: null,

            init() {
                this.syncFromDom();

                this.morphListener = () => {
                    this.$nextTick(() => this.syncFromDom());
                };
                this.pageHideListener = () => {
                    this.queueActiveCell({ immediate: false });
                    this.flushWithKeepalive();
                };
                if (typeof window.Livewire !== 'undefined' && typeof window.Livewire.hook === 'function' && !window.__mealMorphHooked) {
                    window.__mealMorphHooked = true;
                    window.Livewire.hook('morph.updated', () => {
                        window.dispatchEvent(new CustomEvent('meal-allowance-morphed'));
                    });
                }
                window.addEventListener('meal-allowance-morphed', this.morphListener);
                window.addEventListener('pagehide', this.pageHideListener);

                if (window.DadhenRealtime && this.workspaceId) {
                    this.collabUnsubStatus = window.DadhenRealtime.onStatusChange((state) => {
                        this.realtimeState = state;
                    });
                    this.collabChannel = window.DadhenRealtime.join(this.channelName, {
                        onHere: (members) => {
                            this.onlineMembers = members || [];
                        },
                        onJoining: (member, members) => {
                            this.onlineMembers = members || [];
                            if (member && Number(member.id) !== Number(window.DadhenRealtime.getCurrentUser().id)) {
                                window.DadhenRealtime.notify(member.name + ' bergabung ke Uang Makan', 'info', 'meal-join:' + member.id, 3000);
                            }
                        },
                        onLeaving: (member, members) => {
                            this.onlineMembers = members || [];
                            if (member) {
                                Object.keys(this.remoteEditors).forEach((k) => {
                                    if (Number(this.remoteEditors[k]?.userId) === Number(member.id)) {
                                        this.clearRemoteHighlight(k);
                                    }
                                });
                            }
                        },
                        onError: () => {
                            this.realtimeState = 'unavailable';
                        },
                        whispers: {
                            'cell-focus': (payload) => {
                                if (!payload || !payload.coord || !payload.table_id) return;
                                const key = payload.table_id + ':' + payload.coord;
                                this.clearRemoteForTabId(payload.tab_id, key);
                                this.setRemoteHighlight(payload.table_id, payload.coord, payload);
                            },
                            'cell-typing': (payload) => {
                                if (!payload || !payload.coord || !payload.table_id) return;
                                const key = payload.table_id + ':' + payload.coord;
                                const editorName = payload.user_name || 'Rekan Tim';
                                this.clearRemoteForTabId(payload.tab_id, key);
                                this.setRemoteHighlight(payload.table_id, payload.coord, payload);

                                this.remoteTypingSummary = editorName + ' sedang mengetik di ' + payload.coord + '...';
                                if (this.typingClearTimer) clearTimeout(this.typingClearTimer);
                                this.typingClearTimer = setTimeout(() => { this.remoteTypingSummary = ''; }, 3000);

                                if (!(this.isFormulaFocused && Number(this.selectedTableId) === Number(payload.table_id) && this.activeCoord === payload.coord)) {
                                    const td = this.findCellTd(payload.table_id, payload.coord);
                                    if (td) td.textContent = String(payload.value ?? '');
                                }
                                window.DadhenRealtime.notify(
                                    editorName + ' sedang mengedit sel ' + payload.coord + ' (Uang Makan)',
                                    'info',
                                    'meal-typing:' + (payload.user_id || editorName) + ':' + key,
                                    4500
                                );
                            },
                            'cell-blur': (payload) => {
                                if (!payload || !payload.coord || !payload.table_id) return;
                                this.clearRemoteHighlight(payload.table_id + ':' + payload.coord);
                                if (this.typingClearTimer) clearTimeout(this.typingClearTimer);
                                this.remoteTypingSummary = '';
                            },
                        },
                        events: {
                            '.MealAllowanceUpdated': (payload) => {
                                this.handleRemoteUpdated(payload);
                            },
                        },
                    });
                }
            },

            destroy() {
                if (this.typingClearTimer) clearTimeout(this.typingClearTimer);
                if (this.saveTimer) clearTimeout(this.saveTimer);
                if (this.morphListener) {
                    window.removeEventListener('meal-allowance-morphed', this.morphListener);
                    this.morphListener = null;
                }
                if (this.pageHideListener) {
                    window.removeEventListener('pagehide', this.pageHideListener);
                    this.pageHideListener = null;
                }
                if (this.collabUnsubStatus) this.collabUnsubStatus();
                this.collabChannel?.leave();
                this.collabChannel = null;
            },

            syncFromDom() {
                if (!this.$el) return;
                if ($wire && $wire.cellVersions && typeof $wire.cellVersions === 'object') {
                    Object.entries($wire.cellVersions).forEach(([k, v]) => {
                        const numVer = Number(v || 0);
                        if (numVer > Number(this.cellVersions[k] || 0)) {
                            this.cellVersions[k] = numVer;
                        }
                    });
                }
                this.$el.querySelectorAll('td[data-meal-field][data-meal-index][data-meal-table-id]').forEach((td) => {
                    const tid = td.dataset.mealTableId;
                    const idx = td.dataset.mealIndex;
                    const field = td.dataset.mealField;
                    if (!tid || idx === '' || !field) return;
                    const key = tid + ':' + idx + ':' + field;
                    if (this.pendingChanges[key] || this.failedInvalidChanges[key]) {
                        const draft = (this.pendingChanges[key] || this.failedInvalidChanges[key]).value;
                        td.dataset.rawValue = draft;
                        td.textContent = field === 'price' ? formatPriceCellDisplay(draft) : draft;
                        return;
                    }
                    const raw = td.dataset.rawValue !== undefined ? td.dataset.rawValue : td.textContent.trim();
                    this.cellsMap[key] = raw;
                });

                this.$el.querySelectorAll('td[data-meal-total-id]').forEach((totalTd) => {
                    const tid = totalTd.dataset.mealTotalId;
                    if (tid) {
                        const num = parsePriceNumeric(totalTd.textContent);
                        this.tableTotals[tid] = (num !== null && !Number.isNaN(num)) ? num : 0;
                    }
                });
            },

            handleRemoteUpdated(payload) {
                if (!payload || Number(payload.workspace_id) !== Number(this.workspaceId)) return;
                const editorName = payload.editor?.name || 'Rekan Tim';
                this.remoteTypingSummary = '';

                if (payload.action === 'row_added' || payload.action === 'row_deleted') {
                    const actionText = payload.action === 'row_added' ? 'menambahkan' : 'menghapus';
                    window.DadhenRealtime?.notify(editorName + ' ' + actionText + ' baris Uang Makan', 'info', 'meal-row:' + payload.table_id + ':' + payload.action, 2000);
                    if (!this.isFormulaFocused && !this.savePromise && Object.keys(this.pendingChanges).length === 0) {
                        $wire.loadRows();
                    } else {
                        this.pendingRemoteRefresh = true;
                    }
                    return;
                }

                const items = Array.isArray(payload.changes) && payload.changes.length > 0
                    ? payload.changes
                    : [{
                        table_id: payload.table_id,
                        index: payload.index,
                        field: payload.field,
                        coord: payload.coord,
                        value: payload.value,
                        display_value: payload.display_value,
                        table_total: payload.table_total,
                        version: payload.version,
                    }];

                let anyConcurrent = false;
                items.forEach((item) => {
                    if (item.index === null || item.index === undefined || !item.field) return;
                    const tid = item.table_id || payload.table_id;
                    const coord = item.coord || this.columnCoordinate(item.field, item.index);
                    const verKey = tid + ':' + item.index + ':' + item.field;

                    this.clearRemoteHighlight(tid + ':' + coord);

                    const editingSameCell = this.isFormulaFocused
                        && Number(this.selectedTableId) === Number(tid)
                        && Number(this.selectedIndex) === Number(item.index)
                        && this.selectedField === item.field;

                    if (editingSameCell || this.pendingChanges[verKey]) {
                        anyConcurrent = true;
                        window.DadhenRealtime?.notify(
                            'Perhatian: Sel ' + coord + ' baru disimpan oleh ' + editorName + '. Menyimpan edit Anda akan dicegah jika berbenturan.',
                            'warning',
                            'meal-concurrent:' + verKey,
                            2500
                        );
                        return;
                    }

                    const remoteVer = Number(item.version || 0);
                    if (remoteVer > Number(this.cellVersions[verKey] || 0)) {
                        this.cellVersions[verKey] = remoteVer;
                    }
                    const rawVal = String(item.value ?? '');
                    this.cellsMap[verKey] = rawVal;
                    const dispVal = item.field === 'price'
                        ? formatPriceCellDisplay(rawVal)
                        : String(item.display_value ?? rawVal);

                    const td = this.findCellTd(tid, coord);
                    if (td) {
                        td.dataset.rawValue = rawVal;
                        td.textContent = dispVal;
                    }
                    if (item.table_total !== undefined) {
                        this.tableTotals[tid] = Number(item.table_total || 0);
                        const totalTd = this.findTotalTd(tid);
                        if (totalTd) {
                            totalTd.textContent = 'Rp ' + formatIdNumber(this.tableTotals[tid]);
                        }
                    }

                    if (Number(this.selectedTableId) === Number(tid)
                        && Number(this.selectedIndex) === Number(item.index)
                        && this.selectedField === item.field
                        && !this.isFormulaFocused) {
                        this.activeValue = dispVal;
                        this.originalValue = dispVal;
                        this.selectedExpectedVersion = this.cellVersions[verKey] || 0;
                    }
                });

                if (!anyConcurrent) {
                    const firstCoord = items[0]?.coord || payload.coord || '';
                    window.DadhenRealtime?.notify(
                        editorName + (items.length > 1 ? ' memperbarui ' + items.length + ' sel' : ' menyimpan sel ' + firstCoord) + ' (' + (payload.saved_at || '') + ')',
                        'success',
                        'meal-saved:' + payload.table_id + ':' + firstCoord + ':' + (payload.saved_at || ''),
                        1500
                    );
                }
            },

            findCellTd(tableId, coord) {
                return document.querySelector('[data-meal-table-id=\'' + tableId + '\'][data-meal-coordinate=\'' + coord + '\']');
            },

            findTotalTd(tableId) {
                return document.querySelector('[data-meal-total-id=\'' + tableId + '\']');
            },

            setRemoteHighlight(tableId, coord, payload) {
                const key = tableId + ':' + coord;
                this.remoteEditors[key] = {
                    tabId: payload.tab_id,
                    userId: payload.user_id,
                    userName: payload.user_name || 'Rekan Tim',
                };
                const td = this.findCellTd(tableId, coord);
                if (td) {
                    td.classList.add('is-meal-remote-editing');
                    td.setAttribute('data-remote-editor', payload.user_name || 'Rekan Tim');
                }
            },

            clearRemoteForTabId(tabId, keepKey) {
                Object.keys(this.remoteEditors).forEach((k) => {
                    if (k !== keepKey && this.remoteEditors[k]?.tabId === tabId) {
                        this.clearRemoteHighlight(k);
                    }
                });
            },

            clearRemoteHighlight(key) {
                delete this.remoteEditors[key];
                const parts = String(key).split(':');
                if (parts.length !== 2) return;
                const td = this.findCellTd(parts[0], parts[1]);
                if (td) {
                    td.classList.remove('is-meal-remote-editing');
                    td.removeAttribute('data-remote-editor');
                }
            },

            handleFormulaInput() {
                if (!this.canEdit || !this.collabChannel || this.selectedIndex === null || !this.selectedField || !this.selectedTableId) return;
                this.collabChannel.whisperDebounced('meal:' + this.selectedTableId + ':' + this.activeCoord, 'cell-typing', {
                    table_id: this.selectedTableId,
                    coord: this.activeCoord,
                    index: this.selectedIndex,
                    field: this.selectedField,
                    value: this.activeValue,
                }, 140);
            },

            handleFormulaBlur() {
                this.isFormulaFocused = false;
                const queued = this.queueActiveCell({ immediate: true });
                if (!queued && this.pendingRemoteRefresh && !this.savePromise && Object.keys(this.pendingChanges).length === 0) {
                    this.pendingRemoteRefresh = false;
                    $wire.loadRows();
                } else if (this.pendingRemoteRefresh) {
                    this.flushPendingChanges().then((ok) => {
                        if (ok && this.pendingRemoteRefresh && !this.isFormulaFocused) {
                            this.pendingRemoteRefresh = false;
                            $wire.loadRows();
                        }
                    });
                }
            },

            handleFormulaEscape() {
                if (!this.canEdit) return;
                this.activeValue = this.originalValue;
                this.$refs.formulaBar?.blur();
            },

            handleFormulaTab(shiftKey) {
                if (this.selectedIndex === null || !this.selectedTableId) return;
                this.queueActiveCell({ immediate: true });

                const currentColIdx = this.selectedField ? COL_ORDER.indexOf(COL_BY_FIELD[this.selectedField]) : 0;
                let nextColIdx = currentColIdx + (shiftKey ? -1 : 1);
                let nextRowIdx = this.selectedIndex;

                if (nextColIdx >= COL_ORDER.length) {
                    nextColIdx = 0;
                    nextRowIdx += 1;
                } else if (nextColIdx < 0) {
                    nextColIdx = COL_ORDER.length - 1;
                    nextRowIdx -= 1;
                }

                if (nextRowIdx < 0) return;
                const nextLetter = COL_ORDER[nextColIdx];
                const nextField = FIELD_BY_COL[nextLetter];
                const nextCoord = nextLetter + (nextRowIdx + 2);
                const nextTd = this.findCellTd(this.selectedTableId, nextCoord);
                if (!nextTd) {
                    this.flushPendingChanges();
                    return;
                }
                this.selectCell(nextCoord, nextField, nextTd.dataset.rawValue ?? nextTd.textContent.trim(), nextRowIdx, this.selectedTableId, nextTd);
            },

            handleConflict(detail) {
                this.saveState = 'error';
                this.saveMessage = 'Konflik edit: sel baru saja diubah pengguna lain. Tinjau lalu simpan kembali bila diperlukan.';
                if (detail && detail.tableId && detail.index !== undefined && detail.field) {
                    const verKey = detail.tableId + ':' + detail.index + ':' + detail.field;
                    this.cellVersions[verKey] = Number(detail.currentVersion || 0);
                    if (this.pendingChanges[verKey]) {
                        this.pendingChanges[verKey].expected_version = this.cellVersions[verKey];
                    }
                    if (Number(this.selectedTableId) === Number(detail.tableId)
                        && Number(this.selectedIndex) === Number(detail.index)
                        && this.selectedField === detail.field) {
                        this.selectedExpectedVersion = this.cellVersions[verKey];
                    }
                }
            },

            selectCell(coord, field, value, index, tableId, cell) {
                if (this.selectedTableId === tableId && this.selectedIndex === index && this.selectedField === field && this.activeCoord === coord && this.isFormulaFocused) {
                    return;
                }
                // Commit prior active cell immediately on column/row/table switch
                this.queueActiveCell({ immediate: true });

                document.querySelectorAll('.meal-cell.is-selected').forEach(selected => selected.classList.remove('is-selected'));
                if (cell) cell.classList.add('is-selected');

                this.activeCoord = coord;
                this.selectedField = field;
                this.selectedIndex = index;
                this.selectedTableId = tableId;

                let rawSource = value ?? '';
                if (field && index !== null && tableId) {
                    const key = tableId + ':' + index + ':' + field;
                    const wireVer = ($wire.cellVersions && $wire.cellVersions[key] !== undefined)
                        ? Number($wire.cellVersions[key] || 0)
                        : 0;
                    this.cellVersions[key] = Math.max(Number(this.cellVersions[key] || 0), wireVer);
                    this.selectedExpectedVersion = this.cellVersions[key];

                    // Always read the latest client/DOM truth instead of stale Blade @js($value)
                    if (this.pendingChanges[key] !== undefined) {
                        rawSource = this.pendingChanges[key].value;
                    } else if (this.failedInvalidChanges[key] !== undefined) {
                        rawSource = this.failedInvalidChanges[key].value;
                    } else if (this.cellsMap[key] !== undefined) {
                        rawSource = this.cellsMap[key];
                    } else if (cell && cell.dataset && cell.dataset.rawValue !== undefined) {
                        rawSource = cell.dataset.rawValue;
                    } else if (cell) {
                        rawSource = cell.textContent.trim();
                    }

                    const remote = this.remoteEditors[tableId + ':' + coord];
                    if (remote && window.DadhenRealtime) {
                        window.DadhenRealtime.notify(remote.userName + ' sedang mengedit sel ' + coord + ' saat ini.', 'warning', 'meal-busy:' + tableId + ':' + coord, 3000);
                    }
                    this.collabChannel?.whisper('cell-focus', { table_id: tableId, coord: coord, index: index, field: field });
                } else {
                    this.selectedExpectedVersion = null;
                    if (cell) {
                        rawSource = cell.textContent.trim();
                    }
                }

                let displayValue = rawSource !== null && rawSource !== undefined ? String(rawSource) : '';
                if (field === 'price' && displayValue.trim() !== '') {
                    displayValue = formatPriceCellDisplay(displayValue);
                }
                this.activeValue = displayValue;
                this.originalValue = displayValue;
                this.canEdit = !!field && !this.isLocked;
                if (!Object.keys(this.failedInvalidChanges).length && this.saveState !== 'error') {
                    this.saveMessage = '';
                }
                this.$nextTick(() => {
                    const bar = this.$refs.formulaBar;
                    if (bar && typeof bar.focus === 'function') {
                        bar.focus({ preventScroll: true });
                        if (field && typeof bar.select === 'function') {
                            bar.select();
                        }
                    }
                });
            },

            recomputeOptimisticTableTotal(tableId) {
                let sum = 0;
                const prefix = tableId + ':';
                Object.keys(this.cellsMap).forEach((k) => {
                    if (k.startsWith(prefix) && k.endsWith(':price')) {
                        const num = parsePriceNumeric(this.cellsMap[k]);
                        if (num !== null && !Number.isNaN(num)) {
                            sum += num;
                        }
                    }
                });
                this.tableTotals[tableId] = sum;
                const totalTd = this.findTotalTd(tableId);
                if (totalTd) {
                    totalTd.textContent = 'Rp ' + formatIdNumber(sum);
                }
            },

            queueActiveCell(options) {
                const opts = options || {};
                if (!this.canEdit || this.selectedIndex === null || !this.selectedField || !this.selectedTableId) return false;
                const value = String(this.activeValue ?? '').trim();
                const key = this.selectedTableId + ':' + this.selectedIndex + ':' + this.selectedField;
                if (value === this.originalValue && !this.failedInvalidChanges[key]) return false;

                delete this.failedInvalidChanges[key];
                const ver = Number(this.cellVersions[key] ?? this.selectedExpectedVersion ?? 0);

                // Optimistically store & render immediately so the grid never flashes blank
                const prevRaw = this.cellsMap[key];
                this.cellsMap[key] = value;
                const td = this.findCellTd(this.selectedTableId, this.activeCoord);
                if (td) {
                    td.classList.remove('is-meal-cell-invalid');
                    td.dataset.rawValue = value;
                    td.textContent = this.selectedField === 'price' ? formatPriceCellDisplay(value) : value;
                }
                if (this.selectedField === 'price') {
                    this.recomputeOptimisticTableTotal(this.selectedTableId);
                }

                this.pendingChanges[key] = {
                    index: this.selectedIndex,
                    field: this.selectedField,
                    value: value,
                    table_id: this.selectedTableId,
                    expected_version: ver,
                    coord: this.activeCoord,
                    previous_raw: prevRaw !== undefined ? prevRaw : '',
                };
                const formattedVal = this.selectedField === 'price' && value !== '' ? formatPriceCellDisplay(value) : value;
                this.activeValue = formattedVal;
                this.originalValue = formattedVal;
                this.saveState = 'saving';
                this.saveMessage = '';
                if (opts.immediate) {
                    if (this.saveTimer) {
                        clearTimeout(this.saveTimer);
                        this.saveTimer = null;
                    }
                    // Start save immediately unless another fetch is already in flight
                    if (!this.activeFlushPromise) {
                        this.flushPendingChanges();
                    }
                } else {
                    this.scheduleSave();
                }
                return true;
            },

            scheduleSave() {
                if (this.saveTimer) clearTimeout(this.saveTimer);
                this.saveTimer = setTimeout(() => this.flushPendingChanges(), 60);
            },

            async sendChangesRequest(changes, signal) {
                if (this.saveUrl && typeof window.fetch === 'function') {
                    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const headers = window.DadhenRealtime
                        ? window.DadhenRealtime.headers({ 'Accept': 'application/json', 'Content-Type': 'application/json' })
                        : { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf };

                    const response = await window.fetch(this.saveUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: headers,
                        signal: signal,
                        body: JSON.stringify({
                            monthly_workspace_id: this.workspaceId,
                            changes: changes,
                        }),
                    });

                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok && !payload.status) {
                        const err = new Error(payload.message || ('HTTP_' + response.status));
                        err.status = response.status;
                        throw err;
                    }
                    return payload;
                }

                return $wire.saveCells(changes);
            },

            flushWithKeepalive() {
                const entries = Object.values(this.pendingChanges);
                if (!entries.length || !this.saveUrl || typeof window.fetch !== 'function') return;
                const changes = entries.map((item) => ({
                    index: item.index,
                    field: item.field,
                    value: item.value,
                    table_id: item.table_id,
                    expected_version: item.expected_version,
                }));
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const headers = window.DadhenRealtime
                    ? window.DadhenRealtime.headers({ 'Accept': 'application/json', 'Content-Type': 'application/json' })
                    : { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf };

                try {
                    window.fetch(this.saveUrl, {
                        method: 'POST',
                        credentials: 'same-origin',
                        keepalive: true,
                        headers: headers,
                        body: JSON.stringify({
                            monthly_workspace_id: this.workspaceId,
                            changes: changes,
                        }),
                    });
                } catch (e) {}
            },

            async flushPendingChanges() {
                if (this.activeFlushPromise) {
                    return this.activeFlushPromise;
                }

                if (this.saveTimer) {
                    clearTimeout(this.saveTimer);
                    this.saveTimer = null;
                }

                if (!Object.keys(this.pendingChanges).length) {
                    return Object.keys(this.failedInvalidChanges).length === 0;
                }

                const run = (async () => {
                    let overallSuccess = true;
                    while (Object.keys(this.pendingChanges).length > 0) {
                        const batchEntries = Object.entries(this.pendingChanges);
                        const changes = batchEntries.map(([k, item]) => {
                            const latestKnownVer = Number(this.cellVersions[k] ?? 0);
                            const effectiveVer = item.expected_version !== null && item.expected_version !== undefined
                                ? Math.max(Number(item.expected_version), latestKnownVer)
                                : latestKnownVer;
                            return {
                                index: item.index,
                                field: item.field,
                                value: item.value,
                                table_id: item.table_id,
                                expected_version: effectiveVer,
                            };
                        });

                        this.saveState = 'saving';
                        if (!Object.keys(this.failedInvalidChanges).length) {
                            this.saveMessage = '';
                        }

                        this.savePromise = (async () => {
                            let timeoutId = null;
                            const abortCtrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
                            try {
                                const timeoutMs = Number(this.saveTimeoutMs || 10000);
                                const timeoutPromise = new Promise((_, reject) => {
                                    timeoutId = setTimeout(() => {
                                        if (abortCtrl) {
                                            try { abortCtrl.abort(); } catch (e) {}
                                        }
                                        reject(new Error('TIMEOUT'));
                                    }, timeoutMs);
                                });
                                const result = await Promise.race([
                                    this.sendChangesRequest(changes, abortCtrl ? abortCtrl.signal : undefined),
                                    timeoutPromise,
                                ]);

                                if (!result || result.status !== 'success') {
                                    if (result?.status === 'conflict') {
                                        (result.conflicts || []).forEach((conflict) => {
                                            const k = conflict.table_id + ':' + conflict.index + ':' + conflict.field;
                                            this.cellVersions[k] = Number(conflict.current_version || 0);
                                            if (this.pendingChanges[k]) {
                                                this.pendingChanges[k].expected_version = this.cellVersions[k];
                                            }
                                        });
                                        this.saveMessage = 'Konflik edit: data Anda tetap tersimpan di layar. Klik Coba Simpan Lagi untuk menimpa atau muat ulang.';
                                    } else if (result?.status === 'invalid') {
                                        const errKey = result.error_key;
                                        const errMsg = result.error_message || 'Data gagal disimpan. Periksa kembali nilainya.';
                                        if (errKey && this.pendingChanges[errKey]) {
                                            this.failedInvalidChanges[errKey] = this.pendingChanges[errKey];
                                            delete this.pendingChanges[errKey];
                                            const bad = this.failedInvalidChanges[errKey];
                                            const badTd = this.findCellTd(bad.table_id, bad.coord);
                                            if (badTd) badTd.classList.add('is-meal-cell-invalid');
                                        }
                                        this.saveMessage = errMsg;
                                    } else {
                                        this.saveMessage = 'Data gagal disimpan. Periksa koneksi dan coba lagi.';
                                    }
                                    this.saveState = 'error';
                                    return false;
                                }

                                const ackKeys = Array.isArray(result.acknowledged_keys)
                                    ? result.acknowledged_keys
                                    : changes.map((c) => c.table_id + ':' + c.index + ':' + c.field);

                                const sentByKey = {};
                                batchEntries.forEach(([k, obj]) => { sentByKey[k] = obj; });

                                ackKeys.forEach((k) => {
                                    if (this.pendingChanges[k] && this.pendingChanges[k] === sentByKey[k]) {
                                        delete this.pendingChanges[k];
                                    }
                                });

                                (result.saved || []).forEach((saved) => {
                                    const key = saved.table_id + ':' + saved.index + ':' + saved.field;
                                    this.cellVersions[key] = Number(saved.version || 0);
                                    const rawSaved = String(saved.saved_value ?? '');
                                    this.cellsMap[key] = rawSaved;

                                    const coord = saved.coord || this.columnCoordinate(saved.field, saved.index);
                                    const dispSaved = saved.field === 'price' && rawSaved !== ''
                                        ? formatPriceCellDisplay(rawSaved)
                                        : rawSaved;
                                    const td = this.findCellTd(saved.table_id, coord);
                                    if (td && !this.pendingChanges[key]) {
                                        td.classList.remove('is-meal-cell-invalid');
                                        td.dataset.rawValue = rawSaved;
                                        td.textContent = dispSaved;
                                    }
                                    if (saved.table_total !== undefined) {
                                        this.tableTotals[saved.table_id] = Number(saved.table_total || 0);
                                        const totalTd = this.findTotalTd(saved.table_id);
                                        if (totalTd) {
                                            totalTd.textContent = 'Rp ' + formatIdNumber(this.tableTotals[saved.table_id]);
                                        }
                                    }
                                    if (Number(this.selectedTableId) === Number(saved.table_id)
                                        && Number(this.selectedIndex) === Number(saved.index)
                                        && this.selectedField === saved.field) {
                                        this.selectedExpectedVersion = this.cellVersions[key];
                                        if (!this.isFormulaFocused && !this.pendingChanges[key]) {
                                            this.activeValue = dispSaved;
                                            this.originalValue = dispSaved;
                                        }
                                    }
                                    this.collabChannel?.whisper('cell-blur', { table_id: saved.table_id, coord: coord });
                                });

                                this.saveState = Object.keys(this.failedInvalidChanges).length ? 'error' : 'saved';
                                if (!Object.keys(this.failedInvalidChanges).length) {
                                    this.saveMessage = '';
                                }
                                return true;
                            } catch (error) {
                                this.saveState = 'error';
                                this.saveMessage = error && error.message === 'TIMEOUT'
                                    ? 'Permintaan simpan melebihi batas waktu (timeout). Perubahan Anda tetap aman — klik Coba Simpan Lagi.'
                                    : 'Data gagal disimpan. Periksa koneksi dan coba lagi.';
                                console.error('Gagal menyimpan Uang Makan:', error);
                                return false;
                            } finally {
                                if (timeoutId) clearTimeout(timeoutId);
                                this.savePromise = null;
                            }
                        })();

                        const batchOk = await this.savePromise;
                        if (!batchOk) {
                            overallSuccess = false;
                            if (Object.keys(this.pendingChanges).length === 0) {
                                break;
                            }
                            if (!this.saveMessage.includes('valid')) {
                                break;
                            }
                        }
                    }

                    return overallSuccess;
                })();

                this.activeFlushPromise = run;
                try {
                    return await run;
                } finally {
                    if (this.activeFlushPromise === run) {
                        this.activeFlushPromise = null;
                    }
                }
            },

            async retryFailedSaves() {
                this.queueActiveCell();
                if (Object.keys(this.failedInvalidChanges).length > 0 && !Object.keys(this.pendingChanges).length) {
                    Object.entries(this.failedInvalidChanges).forEach(([k, item]) => {
                        this.pendingChanges[k] = item;
                        delete this.failedInvalidChanges[k];
                    });
                }
                return this.flushPendingChanges();
            },

            columnCoordinate(field, index) {
                return (COL_BY_FIELD[field] || 'A') + (Number(index) + 2);
            },

            async saveActiveCell() {
                this.queueActiveCell({ immediate: true });
                return this.flushPendingChanges();
            },

            async addRow(tableId) {
                if (this.isLocked || this.isRowMutation || !(await this.saveActiveCell())) return;
                this.selectedIndex = null;
                this.selectedField = null;
                this.selectedTableId = null;
                this.canEdit = false;
                this.isRowMutation = true;
                this.saveState = 'saving';
                this.saveMessage = '';
                try {
                    await $wire.addRow(tableId);
                    this.cellsMap = {};
                    this.$nextTick(() => this.syncFromDom());
                    this.saveState = Object.keys(this.failedInvalidChanges).length ? 'error' : 'saved';
                } catch (error) {
                    this.saveState = 'error';
                    this.saveMessage = 'Gagal menambahkan baris baru. Silakan coba lagi.';
                    console.error('Gagal menambah baris Uang Makan:', error);
                } finally {
                    this.isRowMutation = false;
                }
            },

            async deleteRow(tableId, index) {
                if (this.isLocked || this.isRowMutation) return;
                if (!window.confirm(this.deleteConfirmMessage)) return;

                // Discard any local pending/invalid edits on the row being deleted so
                // deleting a row never fails or gets blocked by an unsaved edit inside it.
                const rowPrefix = tableId + ':' + index + ':';
                if (Number(this.selectedTableId) === Number(tableId) && Number(this.selectedIndex) === Number(index)) {
                    this.isFormulaFocused = false;
                    this.selectedIndex = null;
                    this.selectedField = null;
                    this.selectedTableId = null;
                    this.canEdit = false;
                } else {
                    this.queueActiveCell({ immediate: true });
                }
                Object.keys(this.pendingChanges).forEach((k) => {
                    if (k.startsWith(rowPrefix)) delete this.pendingChanges[k];
                });
                Object.keys(this.failedInvalidChanges).forEach((k) => {
                    if (k.startsWith(rowPrefix)) delete this.failedInvalidChanges[k];
                });

                await this.flushPendingChanges();

                this.selectedIndex = null;
                this.selectedField = null;
                this.selectedTableId = null;
                this.canEdit = false;
                this.isRowMutation = true;
                this.saveState = 'saving';
                this.saveMessage = '';
                try {
                    await $wire.deleteRow(index, tableId);
                    this.cellsMap = {};
                    const tablePrefix = tableId + ':';
                    Object.keys(this.cellVersions).forEach((k) => {
                        if (k.startsWith(tablePrefix)) delete this.cellVersions[k];
                    });
                    this.$nextTick(() => this.syncFromDom());
                    this.saveState = Object.keys(this.failedInvalidChanges).length ? 'error' : 'saved';
                } catch (error) {
                    this.saveState = 'error';
                    this.saveMessage = 'Gagal menghapus baris. Periksa koneksi dan coba lagi.';
                    console.error('Gagal menghapus baris Uang Makan:', error);
                } finally {
                    this.isRowMutation = false;
                }
            },

            async navigateTo(url) {
                if (await this.saveActiveCell()) {
                    window.location.href = url;
                }
            },
        };
    };
})(window);
