@extends('layouts.app')

@section('content')
<div class="container py-5" style="max-width: 1100px;">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <div class="text-uppercase text-success small fw-bold">Book setup</div>
            <h1 class="h2 mb-2">Schools &amp; Classes</h1>
            <p class="text-muted mb-0">Add the choices that staff can select on each book.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('book-lists.index') }}" class="btn btn-success">Organize Book Lists</a>
            <a href="{{ route('books.index') }}" class="btn btn-outline-secondary">Back to Books</a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger mb-4"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="row g-4">
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h4">Schools</h2>
                    <form method="POST" action="{{ route('book-education.schools.store') }}" class="d-flex gap-2 mb-3">
                        @csrf
                        <input name="name" class="form-control" placeholder="e.g. Cedar School" required>
                        <button class="btn btn-success text-nowrap">Add School</button>
                    </form>
                    <div class="list-group">
                        @forelse($schools as $school)
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                {{ $school->name }}
                                <form method="POST" action="{{ route('book-education.schools.destroy', $school) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Remove this school from future selections?')">Remove</button>
                                </form>
                            </div>
                        @empty
                            <div class="text-muted py-3">No schools added yet.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm h-100">
                <div class="card-body">
                    <h2 class="h4">Classes</h2>
                    <form method="POST" action="{{ route('book-education.classes.store') }}" class="d-flex gap-2 mb-3">
                        @csrf
                        <input name="name" class="form-control" placeholder="e.g. Class 3A" required>
                        <button class="btn btn-success text-nowrap">Add Class</button>
                    </form>
                    <div class="list-group">
                        @forelse($classes as $class)
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                {{ $class->name }}
                                <form method="POST" action="{{ route('book-education.classes.destroy', $class) }}">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Remove this class from future selections?')">Remove</button>
                                </form>
                            </div>
                        @empty
                            <div class="text-muted py-3">No classes added yet.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
