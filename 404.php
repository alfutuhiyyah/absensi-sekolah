<?php
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Halaman Tidak Ditemukan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <style>
        :root {
            --bg-body: #f9fafb;
            --text-primary: #111827;
            --text-secondary: #6b7280;
            --primary-color: #4f46e5;
            --primary-hover: #4338ca;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--bg-body);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            text-align: center;
            color: var(--text-primary);
            padding: 1.25rem;
        }

        .error-container {
            width: 100%;
            max-width: 480px;
            padding: 1rem;
        }

        .error-code {
            font-size: clamp(4rem, 15vw, 6rem);
            font-weight: 800;
            color: var(--primary-color);
            line-height: 1;
            margin-bottom: 1rem;
            letter-spacing: -0.05em;
        }

        .error-title {
            font-size: clamp(1.25rem, 5vw, 1.5rem);
            font-weight: 700;
            margin-bottom: 1rem;
            color: var(--text-primary);
        }

        .error-desc {
            color: var(--text-secondary);
            margin-bottom: 2rem;
            font-size: clamp(0.875rem, 4vw, 1rem);
            line-height: 1.6;
        }

        .btn-home {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background-color: var(--primary-color);
            color: white;
            text-decoration: none;
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 600;
            transition: background-color 0.2s;
            border: none;
            width: auto;
            max-width: 100%;
        }

        .btn-home:hover {
            background-color: var(--primary-hover);
            color: white;
        }

        @media (max-width: 480px) {
            .error-container {
                padding: 0.5rem;
            }

            .btn-home {
                width: 100%;
            }
        }
    </style>
</head>

<body>

    <div class="error-container">
        <div class="error-code">404</div>
        <h1 class="error-title">Halaman Tidak Ditemukan</h1>
        <p class="error-desc">Maaf, halaman yang Anda cari mungkin telah dihapus, dipindahkan, atau tidak tersedia saat
            ini.</p>

        <a href="dashboard.php" class="btn-home">
            <i class="bi bi-arrow-left"></i> Kembali ke Dashboard
        </a>
    </div>

</body>

</html>