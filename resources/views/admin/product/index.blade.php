@extends('layouts.master')
@section('heading', 'Product List')
@section('content')
<div class="container-fluid">

    <div class="row">
         <div class="col-xl-12">
              <div class="card">
                   <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
                        <h4 class="card-title flex-grow-1 mb-0">All Product List (B2C)</h4>
                        <div class="d-flex align-items-center gap-2">
                             <button type="button" class="btn btn-sm btn-success d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#importProductModal">
                                  <iconify-icon icon="solar:upload-track-broken" class="fs-18"></iconify-icon>
                                  Upload CSV
                             </button>
                             <a href="{{ route('admin.product.create') }}" class="btn btn-sm btn-primary d-flex align-items-center gap-1">
                                  <iconify-icon icon="solar:add-circle-broken" class="fs-18"></iconify-icon>
                                  Add Product 
                             </a>
                        </div>
                   </div>
                   <div>
                        <div class="table-responsive">
                             <table class="table align-middle mb-0 table-hover table-centered">
                                  <thead class="bg-light-subtle">
                                       <tr>
                                            <th style="width: 20px;">
                                                 S/N
                                            </th>
                                            <th>Image</th>
                                            <th>Product Name</th>
                                            <th>Price</th>
                                            <th>Discount</th>
                                            <th>Stock</th>
                                            <th>Size</th>
                                            <th>Weight</th>
                                            <th>Unit</th>
                                            <th>Variant Price</th>
                                            <th>Category</th>
                                            {{-- <th>Rating</th> --}}
                                            <th>Description</th>
                                            <th>Action</th>
                                       </tr>
                                  </thead>
                                  <tbody>
                                        @foreach ($products as $product)
                                        <tr>
                                             <td>
                                                  {{ $loop->index + 1 }}
                                             </td>
                                             <td>
                                                  <div class="d-flex align-items-center gap-2">
                                                      <div class="rounded bg-light avatar-md d-flex align-items-center justify-content-center">
                                                            <img src="{{ $product->images }}" alt="" class="avatar-md">
                                                       </div>
                                                  </div>
                                              </td>
                                             <td>{{ $product->title }}</td>
                                             <td>€{{ number_format($product->price, 2) }}</td>
                                             <td>€{{  number_format($product->discount, 2) }}</td>
                                             <td>
                                                  <p class="mb-0 text-muted">{{ $product->availability }} Stock</p>
                                             </td>
                                             <td>
                                                  @if ($product->has_variants == 1)
                                                       @foreach($product->variants as $variant)
                                                            <span class="badge bg-success text-white mb-1">{{ $variant->size }}</span><br>
                                                       @endforeach
                                                  @else
                                                      null
                                                  @endif
                                             </td>
                                             <td>
                                                  @if ($product->has_variants == 1)
                                                       @foreach($product->variants as $variant)
                                                            <span class="badge bg-success text-white mb-1">{{ $variant->weight }}</span><br>
                                                       @endforeach
                                                  @else
                                                      <span class="badge bg-success text-white mb-1">{{ $product->weight }}</span>
                                                  @endif
                                             </td>
                                             <td>
                                                 @if ($product->has_variants == 1)
                                                      @foreach($product->variants as $variant)
                                                            <span class="badge bg-success text-white mb-1">{{ $variant->unit }}</span><br>
                                                       @endforeach
                                                 @else
                                                     <span class="badge bg-success text-white mb-1">{{ $product->unit }}</span>
                                                 @endif
                                             </td>
                                             <td>
                                                  @if ($product->has_variants == 1)
                                                       @foreach ($product->variants as $variant)
                                                         <span class="badge bg-success text-white mb-1">{{ $variant->price }}</span><br>
                                                       @endforeach
                                                  @else
                                                      null
                                                  @endif
                                             </td>
                                             <td> {{ $product->category->title ?? 'Uncategorized' }} </td>
                                             {{-- <td> 
                                                  <span class="badge p-1 bg-light text-dark fs-12 me-1">
                                                       <i class="bx bxs-star align-text-top fs-14 text-warning me-1"></i> 4.5
                                                  </span> 55 Review
                                             </td> --}}
                                             <td>
                                                  {!! \Str::limit($product->description,  100, '...') !!}
                                             </td>
                                             <td>
                                                  <div class="d-flex gap-2">
                                                       <a href="" class="btn btn-light btn-sm"><iconify-icon icon="solar:eye-broken" class="align-middle fs-18"></iconify-icon></a>
                                                       <a href="{{ route('admin.product.edit', $product->id) }}" class="btn btn-soft-primary btn-sm"><iconify-icon icon="solar:pen-2-broken" class="align-middle fs-18"></iconify-icon></a>
                                                       <a href="{{ route('admin.product.delete', $product->id) }}" onclick="event.preventDefault(); document.getElementById('delete-{{ $product->id }}').submit(); return confirm('Are you sure to delete this category?')" class="btn btn-soft-danger btn-sm"><iconify-icon icon="solar:trash-bin-minimalistic-2-broken" class="align-middle fs-18"></iconify-icon></a>
                                                       <form action="{{ route('admin.product.delete', $product->id) }}" id="delete-{{ $product->id }}" class="d-none" method="post">
                                                            @csrf
                                                            @method('DELETE')
                                                       </form>
                                                  </div>
                                             </td>
                                        </tr>
                                        @endforeach
                                  </tbody>
                             </table>
                        </div>
                        <!-- end table-responsive -->
                   </div>
                   <div class="card-footer border-top d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
                        <div class="text-muted fs-13 text-center text-sm-start">
                            Showing <strong>{{ $products->firstItem() ?? 0 }}</strong> to <strong>{{ $products->lastItem() ?? 0 }}</strong> of <strong>{{ number_format($products->total()) }}</strong> products
                        </div>
                        @if ($products->hasPages())
                        <nav aria-label="Product pagination" class="mw-100">
                            <ul class="pagination pagination-sm justify-content-center justify-content-sm-end mb-0 flex-wrap">
                                {{-- Previous Page Link --}}
                                @if ($products->onFirstPage())
                                    <li class="page-item disabled" aria-disabled="true">
                                        <span class="page-link">&laquo; Prev</span>
                                    </li>
                                @else
                                    <li class="page-item">
                                        <a class="page-link" href="{{ $products->appends(request()->query())->previousPageUrl() }}" rel="prev">&laquo; Prev</a>
                                    </li>
                                @endif

                                {{-- Sliding Pagination Elements --}}
                                @php
                                    $currentPage = $products->currentPage();
                                    $lastPage = $products->lastPage();
                                    $start = max(1, $currentPage - 2);
                                    $end = min($lastPage, $currentPage + 2);

                                    if ($end - $start < 4) {
                                        if ($start == 1) {
                                            $end = min($lastPage, $start + 4);
                                        } elseif ($end == $lastPage) {
                                            $start = max(1, $end - 4);
                                        }
                                    }
                                @endphp

                                {{-- First Page & Leading Ellipsis --}}
                                @if ($start > 1)
                                    <li class="page-item">
                                        <a class="page-link" href="{{ $products->appends(request()->query())->url(1) }}">1</a>
                                    </li>
                                    @if ($start > 2)
                                        <li class="page-item disabled" aria-disabled="true">
                                            <span class="page-link">...</span>
                                        </li>
                                    @endif
                                @endif

                                {{-- Numbered Page Window --}}
                                @for ($page = $start; $page <= $end; $page++)
                                    @if ($page == $currentPage)
                                        <li class="page-item active" aria-current="page">
                                            <span class="page-link">{{ $page }}</span>
                                        </li>
                                    @else
                                        <li class="page-item">
                                            <a class="page-link" href="{{ $products->appends(request()->query())->url($page) }}">{{ $page }}</a>
                                        </li>
                                    @endif
                                @endfor

                                {{-- Trailing Ellipsis & Last Page --}}
                                @if ($end < $lastPage)
                                    @if ($end < $lastPage - 1)
                                        <li class="page-item disabled" aria-disabled="true">
                                            <span class="page-link">...</span>
                                        </li>
                                    @endif
                                    <li class="page-item">
                                        <a class="page-link" href="{{ $products->appends(request()->query())->url($lastPage) }}">{{ $lastPage }}</a>
                                    </li>
                                @endif

                                {{-- Next Page Link --}}
                                @if ($products->hasMorePages())
                                    <li class="page-item">
                                        <a class="page-link" href="{{ $products->appends(request()->query())->nextPageUrl() }}" rel="next">Next &raquo;</a>
                                    </li>
                                @else
                                    <li class="page-item disabled" aria-disabled="true">
                                        <span class="page-link">Next &raquo;</span>
                                    </li>
                                @endif
                            </ul>
                        </nav>
                        @endif
                   </div>
              </div>
         </div>

    </div>

    <!-- Import Product Modal -->
    <div class="modal fade" id="importProductModal" tabindex="-1" aria-labelledby="importProductModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="importProductModalLabel">Upload B2C Products (CSV)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('admin.product.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <div class="alert alert-info py-2 px-3 fs-13 mb-3">
                            <i class="bx bx-info-circle me-1"></i>
                            Upload a CSV file (e.g. <code>ProductList0.1.csv</code>). If a product already exists, its <strong>price</strong> and <strong>stock quantity</strong> will be updated. If it does not exist, a new B2C product will be created.
                        </div>

                        <div class="mb-3">
                            <label for="csv_file" class="form-label fw-medium">Select CSV File <span class="text-danger">*</span></label>
                            <input type="file" name="csv_file" id="csv_file" class="form-control" accept=".csv,text/csv" required>
                            <small class="text-muted">Supports headers: <code>Name</code>, <code>Description</code>, <code>Price</code> (optional: <code>Stock</code>, <code>Category</code>)</small>
                        </div>

                        <div class="mb-3">
                            <label for="default_stock" class="form-label fw-medium">Default Stock Quantity</label>
                            <input type="number" name="default_stock" id="default_stock" class="form-control" value="100" min="0" placeholder="e.g. 100">
                            <small class="text-muted">Stock quantity assigned if not specified in CSV, or to update existing products.</small>
                        </div>

                        @if(isset($categories) && count($categories) > 0)
                        <div class="mb-3">
                            <label for="default_category_id" class="form-label fw-medium">Default Category (Optional)</label>
                            <select name="default_category_id" id="default_category_id" class="form-select">
                                <option value="">Auto / Uncategorized</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->title }}</option>
                                @endforeach
                            </select>
                            <small class="text-muted">Used if the CSV does not specify a category for a product.</small>
                        </div>
                        @endif

                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="update_stock" id="update_stock" value="1" checked>
                            <label class="form-check-label" for="update_stock">
                                Update stock quantity for existing products
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary d-flex align-items-center gap-1">
                            <iconify-icon icon="solar:upload-track-broken" class="fs-18"></iconify-icon>
                            Upload & Import
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>
@endsection