<div class="meal-allowance-workspace-root spreadsheet-surface relative flex-1 flex flex-col min-h-0 min-w-0 bg-white"
     @meal-allowance-conflict.window="handleConflict($event.detail)"
     x-data="{
        isLocked: <?php echo \Illuminate\Support\Js::from($isLocked)->toHtml() ?>,
        workspaceId: <?php echo \Illuminate\Support\Js::from($monthlyWorkspaceId)->toHtml() ?>,
        cellVersions: <?php echo \Illuminate\Support\Js::from($cellVersions ?? [])->toHtml() ?>,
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
        pendingChanges: {},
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
        init() {
            if (window.DadhenRealtime && this.workspaceId) {
                this.collabUnsubStatus = window.DadhenRealtime.onStatusChange((state) => {
                    this.realtimeState = state;
                });
                this.collabChannel = window.DadhenRealtime.join('meal-allowance.workspace.' + this.workspaceId, {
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
                            if (!payload || Number(payload.workspace_id) !== Number(this.workspaceId)) return;
                            const editorName = payload.editor?.name || 'Rekan Tim';
                            this.remoteTypingSummary = '';

                            if (payload.action === 'row_added' || payload.action === 'row_deleted') {
                                const actionText = payload.action === 'row_added' ? 'menambahkan' : 'menghapus';
                                window.DadhenRealtime.notify(editorName + ' ' + actionText + ' baris Uang Makan', 'info', 'meal-row:' + payload.table_id + ':' + payload.action, 2000);
                                if (!this.isFormulaFocused) {
                                    $wire.loadRows();
                                } else {
                                    this.pendingRemoteRefresh = true;
                                }
                                return;
                            }

                            const verKey = payload.table_id + ':' + payload.index + ':' + payload.field;
                            const editingSameCell = this.isFormulaFocused
                                && Number(this.selectedTableId) === Number(payload.table_id)
                                && Number(this.selectedIndex) === Number(payload.index)
                                && this.selectedField === payload.field;

                            this.clearRemoteHighlight(payload.table_id + ':' + payload.coord);

                            if (editingSameCell) {
                                window.DadhenRealtime.notify(
                                    'Perhatian: Sel ' + payload.coord + ' baru disimpan oleh ' + editorName + '. Menyimpan edit Anda akan dicegah jika berbenturan.',
                                    'warning',
                                    'meal-concurrent:' + verKey,
                                    2500
                                );
                                return;
                            }

                            this.cellVersions[verKey] = Number(payload.version || 0);
                            const td = this.findCellTd(payload.table_id, payload.coord);
                            if (td) {
                                td.textContent = String(payload.display_value ?? payload.value ?? '');
                            }
                            const totalTd = this.findTotalTd(payload.table_id);
                            if (totalTd) {
                                totalTd.textContent = 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Number(payload.table_total || 0));
                            }
                            window.DadhenRealtime.notify(
                                editorName + ' menyimpan sel ' + (payload.coord || '') + ' (' + (payload.saved_at || '') + ')',
                                'success',
                                'meal-saved:' + verKey + ':' + payload.version,
                                1500
                            );
                            if (!this.isFormulaFocused && !this.savePromise) {
                                $wire.loadRows();
                            } else {
                                this.pendingRemoteRefresh = true;
                            }
                        },
                    },
                });
            }
        },
        destroy() {
            if (this.typingClearTimer) clearTimeout(this.typingClearTimer);
            if (this.saveTimer) clearTimeout(this.saveTimer);
            if (this.collabUnsubStatus) this.collabUnsubStatus();
            this.collabChannel?.leave();
            this.collabChannel = null;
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
        handleConflict(detail) {
            this.saveState = 'error';
            this.saveMessage = 'Konflik edit: sel baru saja diubah pengguna lain. Nilai terbaru telah dimuat.';
            if (detail && detail.tableId && detail.index !== undefined && detail.field) {
                const verKey = detail.tableId + ':' + detail.index + ':' + detail.field;
                this.cellVersions[verKey] = Number(detail.currentVersion || 0);
                this.selectedExpectedVersion = this.cellVersions[verKey];
            }
            const td = this.findCellTd(this.selectedTableId, this.activeCoord);
            if (td) {
                this.activeValue = String(td.textContent || '').trim();
                this.originalValue = this.activeValue;
            }
        },
        selectCell(coord, field, value, index, tableId, cell) {
            // Keep the previous edit locally first. This lets users move
            // across several cells without issuing one HTTP request per cell.
            this.queueActiveCell();
            document.querySelectorAll('.meal-cell.is-selected').forEach(selected => selected.classList.remove('is-selected'));
            if (cell) cell.classList.add('is-selected');
            this.activeCoord = coord;
            this.selectedField = field;
            this.selectedIndex = index;
            this.selectedTableId = tableId;
            if (field && index !== null && tableId) {
                const verKey = tableId + ':' + index + ':' + field;
                const serverVer = ($wire.cellVersions && $wire.cellVersions[verKey] !== undefined) ? $wire.cellVersions[verKey] : (this.cellVersions[verKey] ?? 0);
                this.cellVersions[verKey] = Number(serverVer || 0);
                this.selectedExpectedVersion = this.cellVersions[verKey];
                const remote = this.remoteEditors[tableId + ':' + coord];
                if (remote && window.DadhenRealtime) {
                    window.DadhenRealtime.notify(remote.userName + ' sedang mengedit sel ' + coord + ' saat ini.', 'warning', 'meal-busy:' + tableId + ':' + coord, 3000);
                }
                this.collabChannel?.whisper('cell-focus', { table_id: tableId, coord: coord, index: index, field: field });
            } else {
                this.selectedExpectedVersion = null;
            }
            let displayValue = value ?? '';
            const pendingKey = field && index !== null && tableId ? tableId + ':' + index + ':' + field : null;
            if (pendingKey && this.pendingChanges[pendingKey]) {
                displayValue = this.pendingChanges[pendingKey].value;
            }
            if (field === 'price' && displayValue !== '') {
                displayValue = 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Number(displayValue) || 0);
            }
            this.activeValue = String(displayValue);
            this.originalValue = this.activeValue;
            this.canEdit = !!field && !this.isLocked;
            this.saveMessage = '';
            this.$nextTick(() => this.$refs.formulaBar.focus({ preventScroll: true }));
        },
        queueActiveCell() {
            if (!this.canEdit || this.selectedIndex === null || !this.selectedField || !this.selectedTableId) return false;
            const value = this.activeValue.trim();
            if (value === this.originalValue) return false;

            const key = this.selectedTableId + ':' + this.selectedIndex + ':' + this.selectedField;
            this.pendingChanges[key] = {
                index: this.selectedIndex,
                field: this.selectedField,
                value: value,
                table_id: this.selectedTableId,
                expected_version: this.selectedExpectedVersion,
                coord: this.activeCoord,
            };
            this.originalValue = value;
            this.saveState = 'saving';
            this.saveMessage = '';
            this.scheduleSave();
            return true;
        },
        scheduleSave() {
            if (this.saveTimer) clearTimeout(this.saveTimer);
            this.saveTimer = setTimeout(() => this.flushPendingChanges(), 250);
        },
        async flushPendingChanges() {
            if (this.savePromise) return this.savePromise;
            const changes = Object.values(this.pendingChanges);
            if (!changes.length) return true;
            if (this.saveTimer) {
                clearTimeout(this.saveTimer);
                this.saveTimer = null;
            }

            this.saveState = 'saving';
            this.saveMessage = '';
            this.savePromise = (async () => {
                try {
                    const result = await $wire.saveCells(changes);
                    if (!result || result.status !== 'success') {
                        if (result?.status === 'conflict') {
                            (result.conflicts || []).forEach((conflict) => {
                                const key = conflict.table_id + ':' + conflict.index + ':' + conflict.field;
                                this.cellVersions[key] = Number(conflict.current_version || 0);
                                if (this.pendingChanges[key]) {
                                    this.pendingChanges[key].expected_version = this.cellVersions[key];
                                }
                            });
                            this.saveMessage = 'Konflik edit: data Anda tetap di input. Tinjau lalu simpan kembali bila diperlukan.';
                        } else if (result?.status === 'invalid') {
                            this.saveMessage = 'Data gagal disimpan. Periksa kembali nilainya.';
                        } else {
                            this.saveMessage = 'Data gagal disimpan. Periksa koneksi dan coba lagi.';
                        }
                        this.saveState = 'error';
                        return false;
                    }

                    (result.saved || []).forEach((saved) => {
                        const key = saved.table_id + ':' + saved.index + ':' + saved.field;
                        const pending = this.pendingChanges[key];
                        const sent = changes.find((change) => (
                            change.table_id === saved.table_id
                            && change.index === saved.index
                            && change.field === saved.field
                        ));
                        if (pending && pending === sent) delete this.pendingChanges[key];

                        this.cellVersions[key] = Number(saved.version || 0);
                        const td = this.findCellTd(saved.table_id, saved.coord || this.columnCoordinate(saved.field, saved.index));
                        if (td) {
                            td.textContent = saved.field === 'price' && saved.saved_value !== ''
                                ? 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Number(saved.saved_value || 0))
                                : String(saved.saved_value ?? '');
                        }
                        const totalTd = this.findTotalTd(saved.table_id);
                        if (totalTd) {
                            totalTd.textContent = 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Number(saved.table_total || 0));
                        }
                        if (Number(this.selectedTableId) === Number(saved.table_id)
                            && Number(this.selectedIndex) === Number(saved.index)
                            && this.selectedField === saved.field) {
                            this.selectedExpectedVersion = this.cellVersions[key];
                        }
                        this.collabChannel?.whisper('cell-blur', { table_id: saved.table_id, coord: saved.coord || this.columnCoordinate(saved.field, saved.index) });
                    });
                    this.saveState = 'saved';
                    return true;
                } catch (error) {
                    this.saveState = 'error';
                    this.saveMessage = 'Data gagal disimpan. Periksa koneksi dan coba lagi.';
                    console.error('Gagal menyimpan Uang Makan:', error);
                    return false;
                } finally {
                    this.savePromise = null;
                    if (Object.keys(this.pendingChanges).length && this.saveState !== 'error') this.scheduleSave();
                }
            })();
            return this.savePromise;
        },
        columnCoordinate(field, index) {
            return ({ purchase_date: 'A', item_name: 'B', quantity_kg: 'C', price: 'D' })[field] + (Number(index) + 2);
        },
        async saveActiveCell() {
            this.queueActiveCell();
            return this.flushPendingChanges();
        },
        async addRow(tableId) {
            if (this.isLocked || this.isRowMutation || !(await this.saveActiveCell())) return;
            this.selectedIndex = null;
            this.selectedField = null;
            this.selectedTableId = null;
            this.canEdit = false;
            this.isRowMutation = true;
            try {
                await $wire.addRow(tableId);
            } finally {
                this.isRowMutation = false;
            }
        },
        async deleteRow(tableId, index) {
            if (this.isLocked || this.isRowMutation || !(await this.saveActiveCell())) return;
            if (!window.confirm('Hapus baris ini beserta seluruh datanya secara permanen?')) return;
            this.selectedIndex = null;
            this.selectedField = null;
            this.selectedTableId = null;
            this.canEdit = false;
            this.isRowMutation = true;
            try {
                await $wire.deleteRow(index, tableId);
            } finally {
                this.isRowMutation = false;
            }
        },
        async navigateTo(url) {
            if (await this.saveActiveCell()) window.location.href = url;
        }
     }">
    <style>
        .meal-sheet-scroll {
            overflow: auto;
            position: relative;
            isolation: isolate;
            overscroll-behavior: contain;
            background: #e2e8f0;
        }
        .meal-sheet-table {
            position: relative;
            z-index: 0;
            border-collapse: separate;
            border-spacing: 0;
            table-layout: fixed;
            width: max-content;
            font-family: Calibri, 'Segoe UI', Inter, Arial, sans-serif;
            font-size: 12.5px;
            color: #000;
            background: #fff;
        }
        /* Sticky on <thead> is the reliable vertical-scroll anchor in Chromium
           and WebKit. Individual cells keep their own offsets as a fallback,
           while the table header stays together with # and NO. */
        .meal-sheet-table thead {
            position: sticky;
            top: 0;
            z-index: 55;
        }
        .meal-sheet-table th,
        .meal-sheet-table td {
            height: 32px;
            padding: 2px 6px;
            box-sizing: border-box;
            border-right: 1px solid #d8e5f0;
            border-bottom: 1px solid #d8e5f0;
            background-clip: padding-box;
            overflow: hidden;
            white-space: nowrap;
            text-overflow: ellipsis;
        }
        .meal-sheet-table .meal-corner,
        .meal-sheet-table .meal-row-number-header,
        .meal-sheet-table .meal-row-number {
            position: sticky !important;
            left: 0;
            width: 48px;
            min-width: 48px;
            max-width: 48px;
            padding: 0 4px;
            text-align: center;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            user-select: none;
        }
        /* Keep the two row-label headers visible in the scroll viewport.  The
           explicit backgrounds prevent the first data column from bleeding
           through while the table is scrolled horizontally. */
        .meal-sheet-table .meal-corner {
            top: 0;
            z-index: 60;
            padding: 0;
            background: var(--meal-column-label);
            color: var(--meal-header-text);
        }
        .meal-sheet-table .meal-row-number-header {
            top: 24px;
            z-index: 60;
            height: 34px;
            background: var(--meal-header);
            color: #fff;
            font-size: 11px;
            font-weight: 700;
        }
        .meal-sheet-table .meal-row-number {
            z-index: 20;
            background: var(--meal-cell);
            color: #64748b;
            font-size: 11px;
            font-weight: 600;
        }
        .meal-sheet-table .meal-row-number button {
            background: transparent;
            border: 0;
            color: inherit;
            cursor: pointer;
            font: inherit;
        }
        .meal-sheet-table .meal-row-number button:hover { color: #e11d48; }
        .meal-sheet-table .meal-column-letter {
            position: sticky;
            top: 0;
            z-index: 30;
            height: 24px;
            padding: 0 4px;
            background: #fff;
            color: #64748b;
            border-color: #d8e5f0;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 11px;
            font-weight: 700;
            text-align: center;
        }
        .meal-sheet-table .meal-column-letter.meal-core-column {
            background: var(--meal-column-label);
            color: var(--meal-header-text);
        }
        .meal-sheet-table .meal-data-header {
            position: sticky;
            top: 24px;
            z-index: 25;
            height: 34px;
            background: #fff;
            color: #142b4a;
            text-align: center;
            font-family: Calibri, 'Segoe UI', Inter, Arial, sans-serif;
            font-size: 13px;
            font-weight: 700;
        }
        .meal-sheet-table .meal-data-header.meal-core-column {
            background: var(--meal-header);
            color: #fff;
        }
        .meal-sheet-table .meal-column-letter.meal-frozen,
        .meal-sheet-table .meal-data-header.meal-frozen {
            left: 48px;
            z-index: 50;
        }
        .meal-sheet-table .meal-cell {
            height: 38px;
            background: var(--meal-cell);
            cursor: cell;
        }
        .meal-sheet-table .meal-core-row .meal-row-number,
        .meal-sheet-table .meal-core-cell {
            background: var(--meal-cell);
        }
        .meal-sheet-table .meal-core-row:nth-child(even) .meal-row-number,
        .meal-sheet-table .meal-core-row:nth-child(even) .meal-core-cell {
            background: var(--meal-cell-alt);
        }
        .meal-sheet-table .meal-core-cell:hover { background: var(--meal-hover) !important; }
        .meal-sheet-table .meal-cell.is-selected {
            z-index: 22;
            box-shadow: inset 0 0 0 2px #0284c7;
        }
        .meal-sheet-table .meal-cell.is-meal-remote-editing {
            z-index: 21;
            box-shadow: inset 0 0 0 2px #7c3aed !important;
            background: rgba(245, 243, 255, 0.72) !important;
            position: relative;
        }
        .meal-sheet-table .meal-cell.is-meal-remote-editing::after {
            content: attr(data-remote-editor);
            position: absolute;
            top: 0;
            right: 2px;
            font-size: 9px;
            line-height: 12px;
            font-weight: 700;
            color: #ffffff;
            background-color: #7c3aed;
            padding: 0 4px;
            border-bottom-left-radius: 4px;
            pointer-events: none;
            max-width: 90px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            z-index: 30;
        }
        .meal-sheet-table .meal-cell.is-selected:not(.meal-frozen) { position: relative; }
        .meal-sheet-table .meal-frozen {
            position: sticky;
            left: 48px;
            z-index: 15;
            background-clip: padding-box;
        }
        .meal-sheet-table tbody .meal-cell.meal-frozen { z-index: 35; }
        .meal-sheet-table tbody .meal-cell.meal-frozen.is-selected {
            position: sticky;
            left: 48px;
            z-index: 36;
        }
        .meal-sheet-table .meal-total-row .meal-total-main {
            height: 40px;
            background: var(--meal-total) !important;
            color: #fff;
            font-weight: 800;
            border-top: 2px solid var(--meal-header);
        }
        .meal-sheet-table .meal-total-label {
            text-align: right;
            padding-right: 10px;
        }
        .meal-sheet-table .meal-total-price { text-align: right; }
        .meal-sheet-table .meal-empty { cursor: cell; background: #fff !important; }
        .meal-sheet-table .meal-total-actions {
            padding: 2px 6px;
            background: #f8fafc;
        }
        .meal-block {
            width: max-content;
            margin-bottom: 12px;
            --meal-header: #28506a;
            --meal-header-text: #142b4a;
            --meal-column-label: #e4f0fb;
            --meal-cell: #edf5fb;
            --meal-cell-alt: #e3eff8;
            --meal-hover: #d5eafa;
            --meal-total: #386e87;
            --meal-border: #b7c8d6;
        }
        .meal-block.meal-theme-dark {
            --meal-header: #173b63;
            --meal-header-text: #142b4a;
            --meal-column-label: #dce8f4;
            --meal-cell: #e8f0f8;
            --meal-cell-alt: #dce7f2;
            --meal-hover: #cadbec;
            --meal-total: #173b63;
            --meal-border: #9fb4ca;
        }
        .meal-block .meal-sheet-table th,
        .meal-block .meal-sheet-table td {
            border-color: var(--meal-border);
        }
        .meal-add-table {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            height: 27px;
            padding: 0 9px;
            border: 1px solid #94a3b8;
            border-radius: 4px;
            background: #fff;
            color: #142b4a;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
        }
        .meal-add-table:hover { background: #eff6ff; border-color: #64748b; }
        .meal-add-table:disabled { opacity: .55; cursor: not-allowed; }
        .meal-formula-input:focus {
            outline: none;
            background: #f0f9ff;
            border-color: #7dd3fc;
        }
        @media (max-width: 640px) {
            .meal-toolbar-label { display: none; }
        }
    </style>

    <?php
        $letters = range('A', 'Z');
        $dataColumns = [
            'A' => ['title' => 'TANGGAL', 'width' => 170],
            'B' => ['title' => 'NAMA BARANG', 'width' => 300],
            'C' => ['title' => 'JUMLAH/KG', 'width' => 170],
            'D' => ['title' => 'HARGA', 'width' => 210],
        ];
    ?>

    <div class="h-10 bg-white border-b border-slate-200 px-3 flex items-center gap-2 text-xs shrink-0 shadow-2xs formula-bar-container"
         style="position:sticky;top:0;z-index:70;border-top:2px solid #059669;">
        <div class="w-16 h-7 bg-slate-100 border border-slate-300 rounded flex items-center justify-center font-mono font-bold text-slate-800 shadow-inner shrink-0"
             x-text="activeCoord">A1</div>
        <div class="px-1.5 font-mono font-bold italic text-slate-400 select-none shrink-0">fx</div>
        <span class="w-px h-5 bg-slate-200 shrink-0"></span>
        <input type="text"
               x-ref="formulaBar"
               x-model="activeValue"
               @focus="isFormulaFocused = true"
               @input="handleFormulaInput()"
               @keydown.enter.prevent="saveActiveCell()"
               @blur="isFormulaFocused = false; queueActiveCell(); if (pendingRemoteRefresh) { flushPendingChanges().then(() => { pendingRemoteRefresh = false; $wire.loadRows(); }) }"
               :readonly="!canEdit || isLocked"
               :placeholder="canEdit ? 'Masukkan nilai di sini, lalu tekan Enter' : 'Pilih sel yang bisa diedit untuk memasukkan nilai'"
               class="meal-formula-input flex-1 min-w-0 h-7 px-2.5 bg-transparent border border-transparent rounded text-slate-800 font-mono text-xs">

        <div x-show="remoteTypingSummary" x-cloak class="hidden md:flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-violet-50 text-violet-700 border border-violet-200 text-[11px] font-medium shrink-0 max-w-[220px] truncate">
            <span class="w-1.5 h-1.5 rounded-full bg-violet-500 animate-pulse shrink-0"></span>
            <span class="truncate" x-text="remoteTypingSummary"></span>
        </div>

        <a href="<?php echo e(route('company.workspace', [$workspaceYear, $workspaceMonth])); ?>"
           @click.prevent="navigateTo($el.href)"
           class="px-2.5 py-1 rounded-lg bg-[#142B4A] hover:bg-[#1D3A63] text-white text-[11px] font-semibold flex items-center gap-1.5 shrink-0 transition-colors">
            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
            </svg>
            Analisa
        </a>
        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if(auth()->user()?->isOwner()): ?>
            <a href="<?php echo e(route('payroll.workspace', [$workspaceYear, $workspaceMonth, 'absensi'])); ?>"
               @click.prevent="navigateTo($el.href)"
               class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200/80 text-[11px] font-semibold flex items-center gap-1.5 shrink-0 transition-colors">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                </svg>
                Payroll
            </a>
        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        <a href="<?php echo e(route('meal-allowance.export', [$workspaceYear, $workspaceMonth])); ?>"
           @click.prevent="navigateTo($el.href)"
           class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200/80 text-[11px] font-semibold flex items-center gap-1.5 shrink-0"
           title="Unduh backup Uang Makan dalam format Excel">
            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
            </svg>
            <span class="meal-toolbar-label">Backup Spreadsheet</span>
        </a>
        <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium border shrink-0"
             :class="{
                'bg-emerald-50 text-emerald-700 border-emerald-200/60': saveState === 'saved',
                'bg-amber-50 text-amber-700 border-amber-200': saveState === 'saving',
                'bg-rose-50 text-rose-700 border-rose-200': saveState === 'error'
             }">
            <span class="w-1.5 h-1.5 rounded-full"
                  :class="{
                    'bg-emerald-500': saveState === 'saved',
                    'bg-amber-500 animate-pulse': saveState === 'saving',
                    'bg-rose-500': saveState === 'error'
                  }"></span>
            <span x-text="saveState === 'saving' ? 'Memproses...' : (saveState === 'error' ? 'Gagal menyimpan' : 'Tersimpan')">Tersimpan</span>
        </div>
    </div>
    <div x-show="saveMessage" x-cloak class="px-3 py-1 bg-rose-50 border-b border-rose-200 text-rose-700 text-xs shrink-0" x-text="saveMessage"></div>
    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__errorArgs = ['value'];
$__bag = $errors->getBag($__errorArgs[1] ?? 'default');
if ($__bag->has($__errorArgs[0])) :
if (isset($message)) { $__messageOriginal = $message; }
$message = $__bag->first($__errorArgs[0]); ?>
        <div class="px-3 py-1 bg-rose-50 border-b border-rose-200 text-rose-700 text-xs shrink-0"><?php echo e($message); ?></div>
    <?php unset($message);
if (isset($__messageOriginal)) { $message = $__messageOriginal; }
endif;
unset($__errorArgs, $__bag); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

    <div class="flex-1 flex flex-col min-h-0 min-w-0 p-2 sm:p-3 overflow-hidden">
        <div class="meal-sheet-scroll flex-1 min-h-0 min-w-0">
            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $tables; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $tableIndex => $table): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                <?php $themeClass = $tableIndex % 2 === 0 ? 'meal-theme-light' : 'meal-theme-dark'; ?>
                <div class="meal-block <?php echo e($themeClass); ?>" wire:key="meal-table-<?php echo e($table['id']); ?>">
                    <table class="meal-sheet-table">
                        <colgroup>
                            <col style="width:48px;min-width:48px;max-width:48px">
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $letters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $letter): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <col style="width:<?php echo e($dataColumns[$letter]['width'] ?? 120); ?>px;min-width:<?php echo e($dataColumns[$letter]['width'] ?? 120); ?>px;max-width:<?php echo e($dataColumns[$letter]['width'] ?? 120); ?>px">
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </colgroup>
                        <thead class="meal-sticky-header">
                            <tr>
                                <th class="meal-corner">#</th>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $letters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $letter): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php $isCoreColumn = in_array($letter, ['A', 'B', 'C', 'D'], true); ?>
                                    <th class="meal-column-letter <?php echo e($isCoreColumn ? 'meal-core-column' : ''); ?> <?php echo e($letter === 'A' ? 'meal-frozen' : ''); ?>"
                                        wire:key="meal-letter-<?php echo e($table['id']); ?>-<?php echo e($letter); ?>"
                                        style="width:<?php echo e($dataColumns[$letter]['width'] ?? 120); ?>px;min-width:<?php echo e($dataColumns[$letter]['width'] ?? 120); ?>px;max-width:<?php echo e($dataColumns[$letter]['width'] ?? 120); ?>px">
                                        <?php echo e($letter); ?>

                                    </th>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </tr>
                            <tr>
                                <th class="meal-row-number-header">NO</th>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $letters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $letter): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php $column = $dataColumns[$letter] ?? null; ?>
                                    <th class="meal-data-header <?php echo e(isset($column) ? 'meal-core-column' : ''); ?> <?php echo e($letter === 'A' ? 'meal-frozen' : ''); ?>"
                                        @click="selectCell('<?php echo e($letter); ?>1', null, <?php echo \Illuminate\Support\Js::from($column['title'] ?? '')->toHtml() ?>, null, <?php echo e($table['id']); ?>, $el)"
                                        style="width:<?php echo e($column['width'] ?? 120); ?>px;min-width:<?php echo e($column['width'] ?? 120); ?>px;max-width:<?php echo e($column['width'] ?? 120); ?>px">
                                        <?php echo e($column['title'] ?? ''); ?>

                                    </th>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $table['rows']; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $row): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <?php $sheetRow = $index + 2; ?>
                                <tr wire:key="meal-row-<?php echo e($table['id']); ?>-<?php echo e($index); ?>" class="meal-core-row">
                                    <th class="meal-row-number">
                                        <button type="button"
                                                @click.stop="deleteRow(<?php echo e($table['id']); ?>, <?php echo e($index); ?>)"
                                                :disabled="isLocked || isRowMutation"
                                                title="Hapus baris ini"
                                                aria-label="Hapus baris <?php echo e($index + 1); ?>"
                                                class="w-full h-full p-0 disabled:cursor-not-allowed disabled:opacity-50">
                                            <?php echo e($index + 1); ?>

                                        </button>
                                    </th>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $letters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $letter): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <?php
                                            $fieldByLetter = ['A' => 'purchase_date', 'B' => 'item_name', 'C' => 'quantity_kg', 'D' => 'price'];
                                            $field = $fieldByLetter[$letter] ?? null;
                                            $value = match ($letter) {
                                                'A' => $row['purchase_date'],
                                                'B' => $row['item_name'],
                                                'C' => $row['quantity_kg'],
                                                'D' => $row['price'] !== '' ? 'Rp ' . number_format((float) $row['price'], 0, ',', '.') : '',
                                                default => '',
                                            };
                                            $coord = $letter . $sheetRow;
                                        ?>
                                        <td wire:key="meal-cell-<?php echo e($table['id']); ?>-<?php echo e($coord); ?>"
                                            @click="selectCell('<?php echo e($coord); ?>', <?php echo \Illuminate\Support\Js::from($field)->toHtml() ?>, <?php echo \Illuminate\Support\Js::from($value)->toHtml() ?>, <?php echo \Illuminate\Support\Js::from($field ? $index : null)->toHtml() ?>, <?php echo e($table['id']); ?>, $el)"
                                            class="meal-cell <?php echo e($field ? 'meal-core-cell' : 'meal-empty'); ?> <?php echo e($letter === 'A' ? 'meal-frozen' : ''); ?>"
                                            data-meal-table-id="<?php echo e($table['id']); ?>"
                                            data-meal-coordinate="<?php echo e($coord); ?>"
                                            title="<?php echo e($field ? 'Klik sel, lalu edit melalui formula bar' : ''); ?>"
                                            style="width:<?php echo e($dataColumns[$letter]['width'] ?? 120); ?>px;min-width:<?php echo e($dataColumns[$letter]['width'] ?? 120); ?>px;max-width:<?php echo e($dataColumns[$letter]['width'] ?? 120); ?>px;text-align:<?php echo e(in_array($letter, ['C','D'], true) ? 'right' : 'left'); ?>">
                                            <?php echo e($value); ?>

                                        </td>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </tr>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            <tr class="meal-total-row">
                                <th class="meal-row-number meal-total-main"><?php echo e($table['row_count'] + 1); ?></th>
                                <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $letters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $letter): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php
                                        $totalValue = match ($letter) {
                                            'C' => 'TOTAL',
                                            'D' => 'Rp ' . number_format($table['total'], 0, ',', '.'),
                                            default => '',
                                        };
                                        $totalClass = $letter === 'C' ? 'meal-total-label' : ($letter === 'D' ? 'meal-total-price' : '');
                                        $coord = $letter . ($table['row_count'] + 2);
                                    ?>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($letter === 'E' && $tableIndex === count($tables) - 1): ?>
                                        <td class="meal-cell meal-total-actions"
                                            style="width:<?php echo e($dataColumns[$letter]['width'] ?? 120); ?>px;min-width:<?php echo e($dataColumns[$letter]['width'] ?? 120); ?>px;max-width:<?php echo e($dataColumns[$letter]['width'] ?? 120); ?>px">
                                            <button type="button" class="meal-add-table" @click.prevent="addRow(<?php echo e($table['id']); ?>)" :disabled="isLocked || isRowMutation">
                                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m-7-7h14"></path>
                                                </svg>
                                                TAMBAH BARIS
                                            </button>
                                        </td>
                                    <?php else: ?>
                                        <td @click="selectCell('<?php echo e($coord); ?>', null, <?php echo \Illuminate\Support\Js::from($totalValue)->toHtml() ?>, null, <?php echo e($table['id']); ?>, $el)"
                                            <?php if($letter === 'D'): ?> data-meal-total-id="<?php echo e($table['id']); ?>" <?php endif; ?>
                                            class="meal-cell <?php echo e(in_array($letter, ['A', 'B', 'C', 'D'], true) ? 'meal-total-main' : 'meal-empty'); ?> <?php echo e($letter === 'A' ? 'meal-frozen' : ''); ?> <?php echo e($totalClass); ?>"
                                            style="width:<?php echo e($dataColumns[$letter]['width'] ?? 120); ?>px;min-width:<?php echo e($dataColumns[$letter]['width'] ?? 120); ?>px;max-width:<?php echo e($dataColumns[$letter]['width'] ?? 120); ?>px">
                                            <?php echo e($totalValue); ?>

                                        </td>
                                    <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                            </tr>
                            <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php for($gridOffset = 1; $gridOffset <= 14; $gridOffset++): ?>
                                <?php $gridRow = $table['row_count'] + 2 + $gridOffset; ?>
                                <tr wire:key="meal-empty-row-<?php echo e($table['id']); ?>-<?php echo e($gridRow); ?>">
                                    <th class="meal-row-number"><?php echo e($gridRow - 1); ?></th>
                                    <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php $__currentLoopData = $letters; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $letter): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                        <td wire:key="meal-empty-cell-<?php echo e($table['id']); ?>-<?php echo e($letter); ?>-<?php echo e($gridRow); ?>"
                                            @click="selectCell('<?php echo e($letter); ?><?php echo e($gridRow); ?>', null, '', null, <?php echo e($table['id']); ?>, $el)"
                                            class="meal-cell meal-empty <?php echo e($letter === 'A' ? 'meal-frozen' : ''); ?>"
                                            style="width:<?php echo e($dataColumns[$letter]['width'] ?? 120); ?>px;min-width:<?php echo e($dataColumns[$letter]['width'] ?? 120); ?>px;max-width:<?php echo e($dataColumns[$letter]['width'] ?? 120); ?>px">
                                        </td>
                                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                                </tr>
                            <?php endfor; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>
        </div>
    </div>
</div>
<?php /**PATH C:\Users\Crissencio Dheni S\Documents\JOB 1\resources\views/livewire/meal-allowance-workspace.blade.php ENDPATH**/ ?>