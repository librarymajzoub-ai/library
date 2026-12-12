@extends('layouts.app')

@section('content')
<div class="detail-shell">
    <div class="detail-orb detail-orb-one"></div>
    <div class="detail-orb detail-orb-two"></div>

    <div class="container py-5 position-relative" style="z-index: 2; max-width: 720px;">
        <div class="detail-topbar mb-4 text-center d-block">
            <div class="detail-kicker">PERSONAL PROFILE</div>
            <h1 class="detail-title">Update Your Profile Image</h1>
            <p class="detail-copy mx-auto">Upload a new photo for your account. This only changes your own profile image.</p>

            <div class="mt-3">
                <a href="{{ route('dashboard') }}" class="action-link action-link-muted">
                    Back to Dashboard
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="alert alert-success border-0 mb-4" style="background: rgba(16, 185, 129, 0.18); color: #ecfdf5;">
                {{ session('success') }}
            </div>
        @endif

        <section class="glass-panel">
            <div class="panel-heading mb-4 border-bottom pb-3" style="border-color: rgba(255,255,255,0.05) !important;">
                <span>Account Photo</span>
                <span class="panel-badge">{{ strtoupper($user->role) }}</span>
            </div>

            <form action="{{ route('profile.image.update') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div class="identity-grid mb-4">
                    <div class="form-group-custom">
                        <label class="metric-label">Current Profile Image</label>
                        @include('partials.avatar', [
                            'name' => $user->name,
                            'imageUrl' => $user->profile_image_url,
                            'wrapperClass' => '',
                            'imageClass' => 'user-photo-preview',
                            'fallbackClass' => 'user-photo-fallback',
                        ])
                    </div>

                    <div class="form-group-custom">
                        <label class="metric-label">Upload New Image</label>
                        <input type="file" name="profile_image" class="pro-input @error('profile_image') is-invalid-pro @enderror" accept=".jpg,.jpeg,.png,.webp" required>
                        <small class="text mt-2 helper-copy">JPG, PNG, or WEBP up to 6MB.</small>
                        @error('profile_image') <small class="text-danger mt-1">{{ $message }}</small> @enderror
                    </div>
                </div>

                <div class="pt-4 border-top" style="border-color: rgba(255,255,255,0.05) !important;">
                    <button type="submit" class="action-link action-link-primary w-100 border-0 justify-content-center">
                        Save New Profile Image
                    </button>
                </div>
            </form>
        </section>
    </div>
</div>

<style>
.detail-shell {
    min-height: 100vh;
    background: radial-gradient(circle at top left, rgba(16, 185, 129, 0.12), transparent 30%),
                radial-gradient(circle at bottom right, rgba(14, 165, 233, 0.12), transparent 30%),
                linear-gradient(160deg, #09111a 0%, #0f172a 50%, #111827 100%);
    position: relative; overflow: hidden; color: #f8fafc;
}

.detail-orb { position: fixed; border-radius: 999px; filter: blur(110px); opacity: 0.2; pointer-events: none; }
.detail-orb-one { width: 400px; height: 400px; background: #10b981; top: -150px; left: -100px; }
.detail-orb-two { width: 350px; height: 350px; background: #0ea5e9; bottom: -100px; right: -50px; }

.detail-title { font: 800 2.2rem 'Syne', sans-serif; margin: 0; }
.detail-kicker { color: #10b981; font: 500 0.7rem 'DM Mono', monospace; letter-spacing: 0.2em; margin-bottom: 8px; }
.detail-copy { color: #94a3b8; max-width: 500px; line-height: 1.6; font-size: 0.9rem; }

.glass-panel {
    background: rgba(9, 14, 24, 0.84);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 24px; padding: 40px; backdrop-filter: blur(18px);
}

.panel-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    color: #cbd5e1;
    font: 600 0.82rem 'DM Mono', monospace;
    letter-spacing: 0.08em;
    text-transform: uppercase;
}

.panel-badge {
    padding: 8px 12px;
    border-radius: 999px;
    background: rgba(16, 185, 129, 0.12);
    color: #d1fae5;
    border: 1px solid rgba(16, 185, 129, 0.2);
}

.identity-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; }
.user-photo-preview,
.user-photo-fallback {
    width: 120px;
    height: 120px;
    border-radius: 22px;
    border: 1px solid rgba(255, 255, 255, 0.1);
}
.user-photo-preview {
    object-fit: cover;
    background: rgba(15, 23, 42, 0.7);
}
.user-photo-fallback {
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #10b981, #0ea5e9);
    color: #ffffff;
    font: 800 2.4rem 'Syne', sans-serif;
}

.form-group-custom { display: flex; flex-direction: column; }
.metric-label { color: #94a3b8; font: 500 0.65rem 'DM Mono', monospace; letter-spacing: 0.12em; text-transform: uppercase; margin-bottom: 10px; }
.helper-copy { color: #cbd5e1; font-size: 0.72rem; }

.pro-input {
    background: rgba(15, 23, 42, 0.7);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 12px; padding: 14px 18px; color: #f8fafc; font-size: 0.95rem; transition: all 0.3s ease;
}

.pro-input:focus {
    outline: none; border-color: #10b981; background: rgba(15, 23, 42, 0.9);
    box-shadow: 0 0 15px rgba(16, 185, 129, 0.15);
}

.is-invalid-pro { border-color: #ef4444 !important; }

.action-link { display: inline-flex; align-items: center; padding: 0 24px; min-height: 52px; border-radius: 12px; text-decoration: none; font: 600 0.85rem 'DM Mono', monospace; letter-spacing: 0.05em; transition: all 0.3s ease; }
.action-link-muted { color: #cbd5e1; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,23,42,0.5); }
.action-link-primary { color: #ffffff; background: linear-gradient(135deg, #10b981, #059669); cursor: pointer; }
.action-link-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(16, 185, 129, 0.3); }

@media (max-width: 600px) {
    .identity-grid { grid-template-columns: 1fr; }
    .glass-panel { padding: 24px; }
}
</style>
@endsection
