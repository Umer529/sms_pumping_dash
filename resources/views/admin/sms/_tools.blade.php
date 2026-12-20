{{-- Client-side search + copy/print for a rendered table, matching the panel's
     DataTables toolbar. $csv is the href for the server-side CSV export. --}}
<div class="dt-tools">
    <div class="dt-left">
        <label>Search: <input type="search" oninput="zxTableFilter(this)" placeholder="&#128269;"></label>
    </div>
    <div class="dt-right">
        Show Records:
        <select onchange="location = '{{ request()->fullUrlWithQuery(['per_page' => 'PP']) }}'.replace('PP', this.value)">
            @foreach ([25, 50, 100] as $pp)
                <option value="{{ $pp }}" @selected((int) request('per_page', 25) === $pp)>{{ $pp }}</option>
            @endforeach
        </select>
        entries
    </div>
</div>
<div class="dt-btns">
    <button type="button" class="dt-btn" onclick="zxTableCopy(this)">Copy</button>
    <a class="dt-btn" href="{{ $csv }}">CSV</a>
    <button type="button" class="dt-btn" onclick="window.print()">Print</button>
</div>
