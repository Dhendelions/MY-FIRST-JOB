{{-- Excel-style column letters. $columnCount and $freezeLefts (1-based column => left px). --}}
<tr>
    <th class="sheet-corner">#</th>
    @for($colIndex = 1; $colIndex <= $columnCount; $colIndex++)
        @php $freezeLeft = $freezeLefts[$colIndex] ?? null; @endphp
        <th class="sheet-letter{{ $freezeLeft !== null ? ' sheet-freeze' : '' }}"
            @if($freezeLeft !== null) style="left: {{ $freezeLeft }}px; z-index: 55;" @endif>
            {{ \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex) }}
        </th>
    @endfor
</tr>
