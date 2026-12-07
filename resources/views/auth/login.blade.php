<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - PROJECT MONITORING CMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body style="background-color:#f4f5f7; display:flex; align-items:center; justify-content:center; height:100vh;">
    <div class="card shadow border-0" style="width: 380px;">
        <div class="card-header text-white text-center py-3" style="background-color:#f9571e; font-weight:500;">
            PROJECT MONITORING CMS
        </div>
        <div class="card-body p-4">
            @if($errors->any())
                <div class="alert alert-danger py-2">{{ $errors->first() }}</div>
            @endif
            <form action="{{ route('login.post') }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="name" class="form-control" value="admin" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" value="password123" required>
                </div>
                <button type="submit" class="btn w-100 text-white" style="background-color:#f9571e;">Login</button>
            </form>
        </div>
    </div>
</body>
</html>