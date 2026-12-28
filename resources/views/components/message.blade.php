@if (session('success'))
    <div class="alert alert-success p-1 text-center container">{{ session('success') }}</div>
@elseif ($errors->any())
    <div class="alert alert-danger p-1 text-center container">{{ $errors->first() }}</div>
@endif
