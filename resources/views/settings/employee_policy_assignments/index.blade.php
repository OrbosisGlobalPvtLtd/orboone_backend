@extends('hrms.shared.crud-index')

@section('before_crud_content')
    @include('settings.partials.hub-tabs', ['hub' => 'policies'])
@endsection
