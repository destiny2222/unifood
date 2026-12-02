@php
     $existingJob = $job ?? null;
     $fields = [
          ['name' => 'title', 'label' => 'Job Title', 'required' => true, 'col' => 'col-lg-6', 'placeholder' => 'e.g. Line Cook'],
          ['name' => 'department', 'label' => 'Department', 'required' => false, 'col' => 'col-lg-6', 'placeholder' => 'e.g. Kitchen'],
          ['name' => 'location', 'label' => 'Location', 'required' => true, 'col' => 'col-lg-6', 'placeholder' => 'e.g. London (on site)'],
          ['name' => 'salary', 'label' => 'Salary', 'required' => false, 'col' => 'col-lg-6', 'placeholder' => 'e.g. £12.50 per hour'],
     ];
@endphp

<div class="card mb-3">
     <div class="card-header d-flex justify-content-between align-items-center">
          <h4 class="card-title mb-0">{{ $existingJob ? 'Edit Job: '.$existingJob->title : 'Job Details' }}</h4>
          <a href="{{ route('admin.careers.jobs.index') }}" class="btn btn-sm btn-light">Back to Jobs</a>
     </div>
     <div class="card-body">
          <div class="row">
               @foreach ($fields as $field)
                    <div class="{{ $field['col'] }} mb-3">
                         <label for="job-{{ $field['name'] }}" class="form-label">{{ $field['label'] }} @if ($field['required'])<span class="text-danger">*</span>@endif</label>
                         <input type="text" id="job-{{ $field['name'] }}" name="{{ $field['name'] }}" value="{{ old($field['name'], $existingJob?->{$field['name']}) }}" class="form-control @error($field['name']) is-invalid @enderror" placeholder="{{ $field['placeholder'] }}" @required($field['required'])>
                         @error($field['name'])
                              <div class="invalid-feedback">{{ $message }}</div>
                         @enderror
                    </div>
               @endforeach

               <div class="col-lg-4 mb-3">
                    <label for="job-employment-type" class="form-label">Employment Type <span class="text-danger">*</span></label>
                    <select id="job-employment-type" name="employment_type" class="form-control @error('employment_type') is-invalid @enderror" required>
                         @foreach (\App\Models\JobListing::EMPLOYMENT_TYPES as $value => $label)
                              <option value="{{ $value }}" @selected(old('employment_type', $existingJob?->employment_type) === $value)>{{ $label }}</option>
                         @endforeach
                    </select>
                    @error('employment_type')
                         <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
               </div>

               <div class="col-lg-4 mb-3">
                    <label for="job-closes-on" class="form-label">Closing Date</label>
                    <input type="date" id="job-closes-on" name="closes_on" value="{{ old('closes_on', $existingJob?->closes_on?->format('Y-m-d')) }}" class="form-control @error('closes_on') is-invalid @enderror">
                    <div class="form-text">Leave empty to keep it open until you change the status.</div>
                    @error('closes_on')
                         <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
               </div>

               <div class="col-lg-4 mb-3">
                    <label for="job-status" class="form-label">Status <span class="text-danger">*</span></label>
                    <select id="job-status" name="status" class="form-control @error('status') is-invalid @enderror" required>
                         @foreach (\App\Models\JobListing::STATUSES as $value => $label)
                              <option value="{{ $value }}" @selected(old('status', $existingJob?->status ?? 'open') === $value)>{{ $label }}</option>
                         @endforeach
                    </select>
                    <div class="form-text">Choose "Position filled" when the job is taken.</div>
                    @error('status')
                         <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
               </div>

               <div class="col-12 mb-3">
                    <label for="job-summary" class="form-label">Short Summary <span class="text-danger">*</span></label>
                    <input type="text" id="job-summary" name="summary" maxlength="300" value="{{ old('summary', $existingJob?->summary) }}" class="form-control @error('summary') is-invalid @enderror" placeholder="One or two sentences shown on the careers list" required>
                    @error('summary')
                         <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
               </div>

               <div class="col-12 mb-3">
                    <label for="job-description" class="form-label">Description <span class="text-danger">*</span></label>
                    <textarea id="job-description" name="description" rows="8" class="form-control @error('description') is-invalid @enderror" placeholder="What the job involves. Blank lines start new paragraphs." required>{{ old('description', $existingJob?->description) }}</textarea>
                    @error('description')
                         <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
               </div>

               <div class="col-12 mb-3">
                    <label for="job-requirements" class="form-label">Requirements</label>
                    <textarea id="job-requirements" name="requirements" rows="6" class="form-control @error('requirements') is-invalid @enderror" placeholder="One requirement per line">{{ old('requirements', $existingJob?->requirements) }}</textarea>
                    <div class="form-text">Each line is shown as a bullet point.</div>
                    @error('requirements')
                         <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
               </div>
          </div>
     </div>
</div>
