<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Product\StoreRequest;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Support\Str;
use App\Models\ProductImage;
use Illuminate\Http\Request;
use App\Traits\ProductHelper;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use App\Http\Requests\Admin\Product\UpdateRequest;
use Illuminate\Support\Facades\Log;
use App\Traits\CloudinaryUploadTrait;
use App\Services\B2CProductImportService;


class ProductController extends Controller
{
    use CloudinaryUploadTrait;
    public function index(){
        $products = Product::where(function($q) {
            $q->where('is_b2b', false)->orWhereNull('is_b2b');
        })->with(['category', 'variants'])->orderBy('id', 'desc')->paginate(10);
        $categories = Category::orderBy('title', 'asc')->get();
        return view('admin.product.index', compact('products', 'categories'));
    }

    public function import(Request $request, B2CProductImportService $importService)
    {
        $request->validate([
            'csv_file' => [
                'required',
                'file',
                'max:10240',
                function ($attribute, $value, $fail) {
                    $extension = strtolower($value->getClientOriginalExtension());
                    if (!in_array($extension, ['csv', 'txt'])) {
                        $fail('The ' . $attribute . ' must be a CSV file (.csv).');
                    }
                },
            ],
            'default_stock' => 'nullable|integer|min:0',
            'default_category_id' => 'nullable|exists:categories,id',
            'update_stock' => 'nullable',
        ]);

        try {
            $file = $request->file('csv_file');
            $filePath = $file->getRealPath();

            $stats = $importService->import($filePath, [
                'default_stock' => $request->filled('default_stock') ? (int) $request->input('default_stock') : 100,
                'update_stock' => $request->has('update_stock') ? (bool) $request->input('update_stock') : true,
                'default_category_id' => $request->filled('default_category_id') ? (int) $request->input('default_category_id') : null,
            ]);

            $message = sprintf(
                'CSV imported successfully: %d created, %d updated, %d skipped across %d rows.',
                $stats['created'],
                $stats['updated'],
                $stats['skipped'],
                $stats['rows']
            );

            return redirect()->route('admin.product.index')->with('success', $message);
        } catch (\Throwable $e) {
            Log::error('B2C Product CSV Import error: ' . $e->getMessage());
            return back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }

    public function create(){
        $categories = Category::orderBy('id','desc')->get();
        return view('admin.product.create', [
            'categories' => $categories,
        ]);
    }


    public function store(StoreRequest $request){

        $validatedData = $request->validated();
        
        try{

          
            if ($request->hasFile('image')) {
                $result = $this->uploadImageToCloudinary($request->file('image'), 'mightyolu/upload/product/single');
            }

           
            // foreach ($request->variants as $variant) {
            //     $new_product->variants()->create([
            //         'size'   => $variant['size'],
            //         'weight' => $variant['weight'],
            //         'unit'   => $variant['unit'],
            //         'price'  => $variant['price'],
            //     ]);
            // }

            $validatedData['slug'] = Str::slug($request->title);
            $validatedData['images'] = $result['secure_url'] ?? null;
            $validatedData['has_variants'] = $request->has('has_variants');
            $validatedData['is_b2b'] = $request->has('is_b2b');
            $validatedData['minimum_order_quantity'] = $request->has('is_b2b') ? ($request->minimum_order_quantity ?? 1) : 1;
            $validatedData['discount'] = $request->discount ?? 0;

            if (!$validatedData['has_variants']) {
                $validatedData['weight'] = $request->weight;
                $validatedData['unit'] = $request->unit;
                $validatedData['price'] = $request->price;
            }

            $new_product = Product::create($validatedData);

            if ($validatedData['has_variants'] && is_array($request->variants)) {
                foreach ($request->variants as $variant) {
                    $new_product->variants()->create([
                        'size'   => $variant['size'],
                        'weight' => $variant['weight'],
                        'unit'   => $variant['unit'],
                        'price'  => $variant['price'],
                    ]);
                }
            }


            if($request->has('images')){
                 $imageResults = $this->uploadMultipleToCloudinary(
                    $request->images, 
                    'mightyolu/upload/images', 
                    'image'
                );
                foreach ($imageResults as $result) {
                    if ($result['success']) {
                        ProductImage::create([
                            'product_id' => $new_product->id,
                            // 'image_url' => $result['secure_url'],
                            'image_path' => $result['secure_url'],
                        ]);
                    } else {
                        Log::error('Failed to upload image: ' . $result['error']);
                    }
                }
            }
            
            return redirect()->route('admin.product.index')->with('success', 'Product created successfully');
        }catch(\Exception $e){
            Log::error($e->getMessage());
            return back()->with('error', 'Something went wrong while creating product.');
        }
        
    }

    public function edit($id){
        $product = Product::find($id);
        $categories = Category::orderBy('id','desc')->get();
        return view('admin.product.edit',[
            'categories' => $categories,
            'product' => $product, 
        ]);
    }

    public function update(UpdateRequest $request, $id){
        $validatedData = $request->validated();
       try {
            $product  = Product::findOrFail($id);

            $result = null;
            if ($request->hasFile('image')) {
                $result = $this->uploadImageToCloudinary($request->file('image'), 'mightyolu/upload/product/single');
            }


            $validatedData['slug'] = Str::slug($request->title);
            $validatedData['images'] = $result['secure_url'] ?? $product->images;
            $validatedData['has_variants'] = $request->has('has_variants');
            $validatedData['is_b2b'] = $request->has('is_b2b');
            $validatedData['minimum_order_quantity'] = $request->has('is_b2b') ? ($request->minimum_order_quantity ?? 1) : 1;
            $validatedData['discount'] = $request->discount ?? 0;

            if (!$validatedData['has_variants']) {
                $validatedData['weight'] = $request->weight;
                $validatedData['unit'] = $request->unit;
                $validatedData['price'] = $request->price;
            }

            $product->update($validatedData);

            $variantIds = [];

            if ($validatedData['has_variants'] && is_array($request->variants)) {
                foreach ($request->variants as $variant) {
                    if (isset($variant['_destroy']) && $variant['_destroy'] == '1') {
                        if (!empty($variant['id'])) {
                            $product->variants()->where('id', $variant['id'])->delete();
                        }
                        continue; 
                    }

                    if (!empty($variant['id'])) {
                        $existingVariant = $product->variants()->where('id', $variant['id'])->first();
                        if ($existingVariant) {
                            $existingVariant->update([
                                'size'   => $variant['size'],
                                'weight' => $variant['weight'],
                                'unit'   => $variant['unit'],
                                'price'  => $variant['price'],
                            ]);
                            $variantIds[] = $existingVariant->id;
                        }
                    } else {
                        $newVariant = $product->variants()->create([
                            'size'   => $variant['size'],
                            'weight' => $variant['weight'],
                            'unit'   => $variant['unit'],
                            'price'  => $variant['price'],
                        ]);
                        $variantIds[] = $newVariant->id;
                    }
                }
            }

            

            
            
            

            $productImages = ProductImage::where('product_id', $product->id)->get();

            if ($request->has('images')) {
                $imageResults = $this->uploadMultipleToCloudinary(
                    $request->images, 
                    'mightyolu/upload/images', 
                    'image'
                );

                foreach ($imageResults as $index => $result) {
                    if ($result['success']) {
                        if (isset($productImages[$index])) {
                            // Delete old image from Cloudinary (optional)
                            // $this->deleteFromCloudinary(
                            //     $this->extractPublicId($productImages[$index]->image_path),
                            //     'image'
                            // );

                            // Update existing image record
                            $productImages[$index]->update([
                                'image_path' => $result['secure_url']
                            ]);
                        } else {
                            // Add new image if more uploaded than existing
                            ProductImage::create([
                                'product_id' => $product->id,
                                'image_path' => $result['secure_url'],
                            ]);
                        }
                    } else {
                        Log::error('Failed to upload image: ' . $result['error']);
                    }
                }
            }
            // $productImages = ProductImage::where('product_id', $product->id)->get();

            // if($request->has('images')){
            //     $imageResults = $this->uploadMultipleToCloudinary(
            //         $request->images, 
            //         'mightyolu/upload/images', 
            //         'image'
            //     );
            //     foreach ($imageResults as $result) {
            //         if ($result['success']) {
            //             ProductImage::create([
            //                 'product_id' => $product->id,
            //                 'image_path' => $result['secure_url'],
            //             ]);
            //         } else {
            //             Log::error('Failed to upload image: ' . $result['error']);
            //         }
            //     }
            // }
            return redirect()->route('admin.product.index')->with('success', 'Product updated successfully');
       } catch (\Exception $exception) {
         Log::error($exception->getMessage());
         return back()->with('error', 'Something went wrong, please try again later');
       }
    }

    public function destroy($id){
        try{
            $product = Product::find($id);
            $product->delete();
            return redirect()->route('admin.product.index')->with('success', 'Product deleted successfully');
        }catch( \Exception $exception){
            Log::error($exception->getMessage());
            return back()->with('error', 'Something went wrong, please try again later');
        }
    }

    public function bulkDelete(Request $request)
    {
        try {
            if ($request->has('delete_all_category') && $request->filled('category_id')) {
                $count = Product::where('category_id', $request->input('category_id'))->delete();
                return back()->with('success', "Successfully deleted {$count} products in the selected category.");
            }

            $request->validate([
                'ids' => 'required|array',
                'ids.*' => 'exists:products,id',
            ]);

            $count = Product::whereIn('id', $request->input('ids'))->delete();

            return back()->with('success', "Successfully deleted {$count} selected products.");
        } catch (\Exception $exception) {
            Log::error($exception->getMessage());
            return back()->with('error', 'Something went wrong while executing bulk deletion.');
        }
    }
}
