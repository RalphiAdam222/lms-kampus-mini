@if(session('success'))
    <div class="mb-4 rounded bg-green-100 border border-green-300 text-green-900 px-4 py-3">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="mb-4 rounded bg-red-100 border border-red-300 text-red-900 px-4 py-3">
        <ul class="list-disc ms-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
