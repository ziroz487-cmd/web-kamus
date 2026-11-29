
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class KamusController extends Controller
{
    private function getData(): array
    {
        $path = storage_path('app/Data/kosakata_lengkap.json');

        if (!File::exists($path)) {
            abort(404, 'File data kamus tidak ditemukan.');
        }

        $data = json_decode(File::get($path), true);

        if (!is_array($data)) {
            abort(500, 'Format file JSON tidak valid.');
        }

        return $data;
    }

    public function index()
    {
        return response()->json($this->getData());
    }

    public function search(Request $request)
    {
        $request->validate([
            'q' => 'nullable|string|max:100',
        ]);

        $keyword = trim((string) $request->query('q', ''));

        $keyword = preg_replace('/\s+/u', ' ', $keyword);

        $data = $this->getData();

        if ($keyword === '') {
            return response()->json($data);
        }

        $needle = mb_strtolower($keyword, 'UTF-8');

        $fields = [
            'kata',
            'arti',
            'contoh',
            'terjemahan',
            'dialek',
            'kategori',
            'pelafalan',
            'kelasKata',
            'catatan',
        ];

        $results = [];

        foreach ($data as $index => $item) {
            $score = 999;

            foreach ($fields as $field) {
                $value = preg_replace(
                    '/\s+/u',
                    ' ',
                    trim((string) ($item[$field] ?? ''))
                );

                $value = mb_strtolower($value, 'UTF-8');

                if ($value === '') {
                    continue;
                }

                if ($field === 'kata' && $value === $needle) {
                    $score = min($score, 0);
                } elseif (
                    $field === 'kata' &&
                    str_starts_with($value, $needle)
                ) {
                    $score = min($score, 1);
                } elseif (
                    $field === 'kata' &&
                    str_contains($value, $needle)
                ) {
                    $score = min($score, 2);
                } elseif (str_contains($value, $needle)) {
                    $score = min($score, 3);
                }
            }

            if ($score !== 999) {
                $results[] = [
                    'score' => $score,
                    'index' => $index,
                    'item' => $item,
                ];
            }
        }

        usort($results, function ($a, $b) {
            return ($a['score'] <=> $b['score'])
                ?: ($a['index'] <=> $b['index']);
        });

        $results = array_map(
            fn ($result) => $result['item'],
            $results
        );

        return response()->json(array_values($results));
    }

    public function show(string $id)
    {
        $item = collect($this->getData())
            ->firstWhere('id', $id);

        if (!$item) {
            return response()->json([
                'message' => 'Kosakata tidak ditemukan.'
            ], 404);
        }

        return response()->json($item);
    }
}
