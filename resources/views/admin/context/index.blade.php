@extends('layouts.admin')
@section('content')<h1>Switch product</h1><form method="POST" action="{{ route('admin.context.store') }}">@csrf<label>Product<select name="product_id" required>@foreach($products as $product)<option value="{{ $product->id }}">{{ $product->name }} ({{ $product->code }})</option>@endforeach</select></label><button type="submit">Continue</button></form>@endsection
