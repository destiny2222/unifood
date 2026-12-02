@extends('layouts.master')
@section('heading', 'Add Job')
@section('content')
<div class="container-xxl">
     <div class="row">
          <div class="col-xl-12">
               <form action="{{ route('admin.careers.jobs.store') }}" method="POST">
                    @csrf
                    @include('admin.career.jobs._form')
                    <div class="p-3 bg-light mb-3 rounded">
                         <button type="submit" class="btn btn-success w-100">Create Job</button>
                    </div>
               </form>
          </div>
     </div>
</div>
@endsection
