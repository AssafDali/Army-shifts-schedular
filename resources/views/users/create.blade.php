{{-- resources/views/users/create.blade.php --}}
@extends('layouts.sidebar')

@section('title', 'הוסף חייל')
@section('heading', 'הוסף חייל חדש')
@section('subheading', 'הזן את פרטי החייל ותפקידיו')

@section('actions')
    <a href="{{ route('users.index') }}" class="btn-secondary">חזרה לרשימה</a>
@endsection

@section('content')
    <div class="mx-auto max-w-xl">
        <div class="card">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 class="font-semibold text-slate-800">פרטי החייל</h2>
            </div>
            <form method="POST" action="{{ route('users.store') }}" class="p-6 space-y-5">
                @csrf

                <div>
                    <label for="name" class="form-label">שם מלא <span class="text-red-500">*</span></label>
                    <input type="text" id="name" name="name"
                           value="{{ old('name') }}" placeholder="לדוגמה: דוד כהן"
                           class="form-input-rtl @error('name') border-red-400 ring-2 ring-red-200 @enderror"
                           required autofocus>
                    @error('name')<p class="form-error">{{ $message }}</p>@enderror
                </div>



                {{-- Roles --}}
                <div>
                    <label class="form-label">תפקידים <span class="text-red-500">*</span></label>
                    <p class="mb-2 text-xs text-slate-400">סמן לפחות תפקיד אחד. ניתן לסמן מספר תפקידים.</p>
                    <div class="space-y-2 rounded-lg border border-slate-200 p-4">
                        @foreach($roles as $role)
                            <label class="flex cursor-pointer items-center gap-3 rounded-md px-2 py-1.5 hover:bg-slate-50 transition">
                                <input type="checkbox" name="role_ids[]"
                                       value="{{ $role->id }}"
                                       {{ in_array($role->id, old('role_ids', [])) ? 'checked' : '' }}
                                       class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="text-sm font-medium text-slate-700">{{ $role->name }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('role_ids')<p class="form-error">{{ $message }}</p>@enderror
                </div>

                {{-- Admin toggle --}}
                <div>
                    <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 px-4 py-3 hover:bg-slate-50 transition">
                        <input type="checkbox" name="is_admin" value="1"
                               {{ old('is_admin') ? 'checked' : '' }}
                               class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <div>
                            <p class="text-sm font-semibold text-slate-800">גישת מנהל</p>
                            <p class="text-xs text-slate-400">יאפשר כניסה למערכת ניהול הלוח</p>
                        </div>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
                    <a href="{{ route('users.index') }}" class="btn-secondary">ביטול</a>
                    <button type="submit" class="btn-primary">הוסף חייל</button>
                </div>
            </form>
        </div>
    </div>
@endsection
