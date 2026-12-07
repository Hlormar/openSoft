<?php

namespace App\Http\Controllers;

use App\Models\Fraction;
use App\Models\User;
use App\Models\WebsiteDate;

// запрос для валидации
use App\Http\Requests\FractionRequest;

//для сохр картинок в хранилище
use Illuminate\Support\Facades\Storage;

// проверка прав через Gates
use Illuminate\Support\Facades\Gate;

// для изм размера картинок
use Intervention\Image\Laravel\Facades\Image;
use Illuminate\Support\Str;
use Illuminate\Http\UploadedFile;
use Intervention\Image\Format;

class FractionController extends Controller
{
    // Получение всех фракций
    public function index(?User $user = null)
    {
        $fractionsQuery = Fraction::orderBy('created_at');
        $trashedQuery = Fraction::onlyTrashed()->orderBy('created_at');

        // Если передан пользователь — показываем только его карточки.
        if ($user) {
            $fractionsQuery->where('user_id', $user->id);
            $trashedQuery->where('user_id', $user->id);
        }

        $fractions = $fractionsQuery->get();

        // Администратор видит ещё и мягко удалённые фракции.
        $trashedFractions = auth()->check() && auth()->user()->is_admin
            ? $trashedQuery->get()
            : collect();

        $websiteDate = WebsiteDate::first();

        return view('index', compact(
            'fractions',
            'trashedFractions',
            'websiteDate'
        ));
    }

    public function feed()
    {
        $followingIds = auth()->user()->following()->pluck('users.id')->all();

        $fractions = Fraction::whereIn('user_id', $followingIds)
            ->orderByDesc('created_at')
            ->get();

        $trashedFractions = collect();
        $websiteDate = WebsiteDate::first();

        return view('index', compact(
            'fractions',
            'trashedFractions',
            'websiteDate'
        ));
    }

    //приватная функция сжатия и сохранения картинки, возвращает относительный путь
    private function saveImage(UploadedFile $file): string
    {
        //сжатие до максимального размера, сохраяняя пропорцию
        $image = Image::decode($file)
            ->scaleDown(
                width: 1920,
                height: 1080
            );

        $encodedImage = $image->encodeUsingFormat(
            Format::WEBP,
            quality: 90
        );

        $filename = Str::uuid() . '.webp';

        Storage::disk('public')->put(
            'laravel/res/adeptus/' . $filename,
            (string) $encodedImage
        );

        return 'res/adeptus/' . $filename;
    }

    // Отображение формы создания
    public function create()
    {
        Gate::authorize('create-fraction');

        $websiteDate = WebsiteDate::first();
        return view('fractions.form', compact('websiteDate'));
    }

    // Сохранение новой фракции
    public function store(FractionRequest $request)
    {
        Gate::authorize('create-fraction');

        $validated = $request->validated();


        if ($request->hasFile('image')) {
            $validated['image_path'] = $this->saveImage(
                $request->file('image')
            );
        }

        unset($validated['image']);

        Fraction::create($validated);

        return redirect()->route('fractions.index');
    }

    // Отображение отдельной фракции
    public function show(Fraction $fraction)
    {
        $user = auth()->user();

        $followingIds = $user
            ? $user->following()->pluck('users.id')->all()
            : [];

        return response()->json([
            'id' => $fraction->id,
            'name' => $fraction->name,
            'subtitle' => $fraction->subtitle,
            'description' => $fraction->description,
            'image' => asset('storage/laravel/' . $fraction->image_path),
            'user_id' => $fraction->user_id,
            'can_update' => $user ? Gate::allows('update-fraction', $fraction) : false,
            'can_delete' => $user ? Gate::allows('delete-fraction', $fraction) : false,
            'can_comment' => (bool) $user,
            'comments' => $fraction->comments()
                ->with('user')
                ->latest()
                ->get()
                ->map(fn ($comment) => $comment->toModalArray($user, $followingIds)),
        ]);
    }

    // Отображение формы редактирования
    public function edit(Fraction $fraction)
    {
        Gate::authorize('update-fraction', $fraction);

        $websiteDate = WebsiteDate::first();

        return view('fractions.form', compact(
            'fraction',
            'websiteDate'
        ));
    }

    // Обновление существующей фракции
    public function update(FractionRequest $request, Fraction $fraction)
    {
        Gate::authorize('update-fraction', $fraction);

        $validated = $request->validated();

        if ($request->hasFile('image')) {

            // Сохраняем новое изображение.
            $newImagePath = $this->saveImage(
                $request->file('image')
            );

            // Удаляем старое изображение.
            if ($fraction->image_path) {
                Storage::disk('public')->delete(
                    'laravel/' . $fraction->image_path
                );
            }

            $validated['image_path'] = $newImagePath;
        }

        unset($validated['image']);

        $fraction->update($validated);

        return redirect()->route('fractions.index');
    }

    // Мягкое удаление фракции (только владелец)
    public function destroy(Fraction $fraction)
    {
        Gate::authorize('delete-fraction', $fraction);

        $fraction->delete();

        return redirect()->route('fractions.index');
    }

    // Восстановление мягко удалённой фракции (только администратор)
    public function restore(Fraction $fraction)
    {
        Gate::authorize('restore-fraction', $fraction);

        $fraction->restore();

        return redirect()->route('fractions.index');
    }

    // Безвозвратное удаление (только администратор)
    public function forceDestroy(Fraction $fraction)
    {
        Gate::authorize('force-delete-fraction', $fraction);

        $fraction->forceDelete();

        return redirect()->route('fractions.index');
    }
}