@if (session('success'))
    <div {{ $attributes->merge(['class' => 'alert alert-success p-1 text-center']) }}>{{ session('success') }}</div>
@elseif ($errors->any())
    <div {{ $attributes->merge(['class' => 'alert alert-danger p-1 text-center']) }}>{{ $errors->first() }}</div>
@endif
