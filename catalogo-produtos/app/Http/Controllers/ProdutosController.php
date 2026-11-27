<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Produtos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProdutosController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $produtos = Produtos::with('categoria')
            ->withCount(['opcoes as opcoes_count' => fn ($q) => $q->where('ativo', true)])
            ->when($search, fn ($q) => $q->where('nome', 'like', "%{$search}%"))
            ->orderBy('nome')
            ->get();

        return view('produtos.index', compact('produtos'));
    }

    public function create()
    {
        $categorias = Categoria::orderBy('nome')->get();

        return view('produtos.produtos_create', compact('categorias'));
    }

    public function storeProdutos(Request $request)
    {
        $dados = $request->validate([
            'nome' => 'required|string|max:255',
            'descricao' => 'required|string',
            'preco' => 'required|numeric|min:0',
            'imagem' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
            'categoria_id' => 'required|exists:categorias,id',
        ]);

        $dados['imagem'] = $request->file('imagem')->store('produtos', 'public');
        Produtos::create($dados);

        return redirect()->route('produtos.create')->with('msg', 'Produto cadastrado com sucesso!');
    }

    public function edit($id)
    {
        $produtos = Produtos::findOrFail($id);
        $categorias = Categoria::orderBy('nome')->get();

        return view('produtos.edit', compact('produtos', 'categorias'));
    }

    public function update(Request $request, $id)
    {
        $dados = $request->validate([
            'nome' => 'required|string|max:255',
            'descricao' => 'required|string',
            'preco' => 'required|numeric|min:0',
            'imagem' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'categoria_id' => 'required|exists:categorias,id',
        ]);

        $produto = Produtos::findOrFail($id);

        if ($request->hasFile('imagem')) {
            if ($produto->imagem) {
                Storage::disk('public')->delete($produto->imagem);
            }
            $dados['imagem'] = $request->file('imagem')->store('produtos', 'public');
        } else {
            unset($dados['imagem']);
        }

        $produto->update($dados);

        return redirect()->route('produtos.index')->with('msg', 'Produto atualizado com sucesso!');
    }

    public function toggleStatus($id)
    {
        $produto = Produtos::findOrFail($id);
        $produto->ativo = ! $produto->ativo;
        $produto->save();

        return redirect()->route('produtos.index');
    }
}
