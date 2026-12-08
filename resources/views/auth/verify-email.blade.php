@extends('layouts.admin')
@section('content')<h1>Verify your email</h1><p>Please verify your email before continuing.</p><form method="POST" action="{{ route('verification.send') }}">@csrf<button type="submit">Send verification email</button></form>@endsection
