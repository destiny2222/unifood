@extends('layouts.master')
@section('heading', 'Edit Job')
@section('content')
<div class="container-xxl">
     <div class="row">
          <div class="col-xl-12">
               <form action="{{ route('admin.careers.jobs.update', $job) }}" method="POST">
                    @csrf
                    @method('PUT')
                    @include('admin.career.jobs._form', ['job' => $job])
                    <div class="p-3 bg-light mb-3 rounded">
                         <button type="submit" class="btn btn-success w-100">Update Job</button>
                    </div>
               </form>
          </div>
     </div>
</div>
@endsection
