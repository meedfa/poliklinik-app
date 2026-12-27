@props(['data'])

<a href="{{ route('admin.laporan', ['data' => $data, 'format' => 'xlsx']) }}" class="btn btn-outline">Unduh Excel</a>
<a href="{{ route('admin.laporan', ['data' => $data, 'format' => 'pdf']) }}" class="btn btn-outline">Unduh PDF</a>
