<?php

namespace App\Http\Controllers;

// use App\Http\Requests\ProductStoreRequest;
// use App\Http\Requests\ProductUpdateRequest;
use App\Models\Product;
// use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
// use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        // $products = Product::all();

        return view('products.index', [
            // 'products' => $products,
            'products' => collect(),
        ]);
    }

    public function create(Request $request)
    {
        return view('products.form');
    }

    public function store(Request $request)
    {
        try{
            // validar los inputs del request
            $validated = $request->validate([
                'name' => 'required|string|max:40',
                'price' => 'required|numeric|min:1|max:9999999',
                'description' => 'required|string',
            ]);
            $id = $request->input('id', null);
            if ($id) {
                // actualizar producto existente
                $product = Product::find($id);
                $product->update($validated);
            }else{
                // agregar producto nuevo
                $product = Product::create($validated);
            }
            return redirect()->route('products.index')->with('success', 'Producto registrado exitosamente.');
        }catch(ValidationException $e){
            return redirect()->back()->withErrors($e->errors())->withInput();
        }catch(\Exception $e){
            return redirect()->back()->withInput()->with('error', $e->getMessage() );
        }
    }

    public function edit(Request $request, Product $product)
    {
        //$product = Product::find($product);
        
        return view('products.form', [
            'product' => $product,
        ]);
    }

    // public function update(ProductUpdateRequest $request, Product $product)
    // {
    //     $product->update($request->validated());

    //     session()->flash('Product.name', $product->name);

    //     return redirect()->route('products.index');
    // }

    public function destroy(Request $request, Product $product)
    {
        $product->delete();

        return redirect()->route('products.index')->with('success', 'Producto eliminado exitosamente!!!');
    }

    public function dataTable(Request $request)
    {
        // Validar params de DataTables (opcional, pero seguro)
        $request->validate([
            'draw' => 'integer',
            'start' => 'integer|min:0',
            'length' => 'integer|min:1|max:100',
            'search.value' => 'nullable|string|max:255',
        ]);

        // Query base
        $query = Product::query();

        // Búsqueda en varios campos
        $search = $request->input('search.value');
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%")
                  ->orWhere('price', 'like', "%{$search}%");
            });
        }

        // Total de registros sin filtros (para recordsTotal)
        $totalRecords = Product::count();

        // Registros filtrados (recordsFiltered)
        $filteredRecords = clone $query;
        $recordsFiltered = $filteredRecords->count();

        // get y set Ordenación (columna y dirección)
        $columns = ['name', 'description', 'price', 'id']; // Orden de columnas en tabla
        $orderColumn = $request->input('order.0.column', 0);
        $orderDir = $request->input('order.0.dir', 'asc');
        $query->orderBy($columns[$orderColumn] ?? 'id', $orderDir);

        // Paginación
        $start = $request->input('start', 0);
        $length = $request->input('length', 10);
        $data = $query->skip($start)->take($length)->get();

        // Formatear los datos para el componente DataTables
        // TODO: Formatear del lado del cliente
        $data = $data->map(function ($product) {
            return [
                'name' => $product->name,
                'description' => $product->description,
                'price' => '$' . number_format($product->price, 2),
                'actions' => '
                    <button class="btn btn-primary btn-sm" onclick="execute(\'/products/' . $product->id . '/edit\')">
                        <i class="bi bi-pencil"></i> <span class="d-none d-sm-inline">Edit</span>
                    </button>
                    <button class="btn btn-danger btn-sm" onclick="deleteRecord(\'/products/' . $product->id . '\')">
                        <i class="bi bi-trash"></i> <span class="d-none d-sm-inline">Delete</span>
                    </button>
                ',
            ];
        });

        // Respuesta JSON en formato requerido por DataTables
        return response()->json([
            'draw' => (int) $request->input('draw'), // Eco del draw para sync
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

}
