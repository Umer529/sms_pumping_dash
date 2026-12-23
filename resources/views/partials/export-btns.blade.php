{{-- Copy / download the table in the same panel, as it is shown on this page. --}}
<div style="display:flex;gap:6px;flex-wrap:wrap;padding:12px 16px">
    @foreach (['copy' => 'Copy', 'txt' => 'TXT', 'csv' => 'CSV', 'xls' => 'Excel'] as $kind => $label)
        <button type="button" class="zx-btn blue" style="padding:6px 12px" onclick="zxExport(this, '{{ $kind }}', '{{ $name }}')">{{ $label }}</button>
    @endforeach
</div>
