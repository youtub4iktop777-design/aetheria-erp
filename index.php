<?php
// ==========================================================
// AETHERIA DIGITAL v1.0
// ==========================================================
declare(strict_types=1);
ini_set('display_errors', '1');
error_reporting(E_ALL);

session_start();

// Инициализация данных при первом запуске. По 2 примера в каждый раздел.
if (!isset($_SESSION['sys_init'])) {
    $_SESSION['company'] = ['title' => 'Aetheria Digital', 'director' => 'Соболев И.Д.'];
    $_SESSION['users'] = [['id' => 1, 'login' => 'admin', 'pass' => '123', 'fio' => 'Соболев И.Д.', 'role' => 'Администратор']];

    // === ЗАКАЗЧИКИ (2 примера) ===
    $_SESSION['customers'] = [
        ['id' => 1, 'name' => 'ООО "СберТех"', 'inn' => '7707083893', 'type' => 'ЮЛ'],
        ['id' => 2, 'name' => 'ИП Макаров Д.С.', 'inn' => '503290435200', 'type' => 'ИП']
    ];

    // === СОТРУДНИКИ (2 примера) ===
    $_SESSION['employees'] = [
        ['id' => 1, 'lname' => 'Кузнецов', 'fname' => 'Михаил', 'salary' => 180000, 'pos' => 'TeamLead'],
        ['id' => 2, 'lname' => 'Федорова', 'fname' => 'Анна', 'salary' => 110000, 'pos' => 'UI/UX']
    ];

    // === ПОДРЯДЧИКИ (2 примера) ===
    $_SESSION['contractors'] = [
        ['id' => 1, 'lname' => 'Григорьев', 'fname' => 'Олег', 'service' => 'SEO-аудит', 'price' => 2500],
        ['id' => 2, 'lname' => 'Морозов', 'fname' => 'Николай', 'service' => 'Копирайтинг', 'price' => 1200]
    ];

    // === ОБОРУДОВАНИЕ (2 примера) ===
    $_SESSION['equipment'] = [
        ['id' => 1, 'name' => 'Сервер SuperMicro', 'price' => 45000],
        ['id' => 2, 'name' => 'Ноутбук MacBook Pro', 'price' => 15000]
    ];

    // === УСЛУГИ (2 примера) ===
    $_SESSION['services'] = [
        ['id' => 1, 'name' => 'Разработка ПО', 'price' => 5000],
        ['id' => 2, 'name' => 'Техническая поддержка', 'price' => 30000]
    ];

    // === ПРОЕКТЫ (2 примера) ===
    $_SESSION['projects'] = [
        ['id' => 1, 'name' => 'CRM-система для Сбера', 'desc' => 'Учет клиентов', 'status' => 'Активен'],
        ['id' => 2, 'name' => 'Мобильное приложение', 'desc' => 'iOS и Android', 'status' => 'В ожидании']
    ];

    $_SESSION['project_resources'] = [];
    $_SESSION['logs'] = [
        ['dt' => date('Y-m-d H:i:s'), 'msg' => 'Система Aetheria Digital запущена.']
    ];
    $_SESSION['sys_init'] = true;
}

// Обработка выхода из системы.
if (isset($_GET['act']) && $_GET['act'] === 'logout') {
    unset($_SESSION['auth']);
    header('Location: ?p=login');
    exit;
}

// Авторизация: проверяем логин и пароль.
if (isset($_POST['login'], $_POST['pass'])) {
    foreach ($_SESSION['users'] as $u) {
        if ($u['login'] === $_POST['login'] && $u['pass'] === $_POST['pass']) {
            $_SESSION['auth'] = $u;
            $_SESSION['logs'][] = ['dt' => date('Y-m-d H:i:s'), 'msg' => "Вход: {$u['fio']}"];
            header('Location: ?p=dashboard');
            exit;
        }
    }
    $login_error = 'Неверный логин или пароль!';
}

// Определяем текущую страницу и действие.
$page = $_GET['p'] ?? 'login';
$act = $_GET['act'] ?? 'list';

if (!isset($_SESSION['auth']) && $page !== 'login') {
    $page = 'login';
}

// Обработка POST-запросов (добавление, удаление, смена статуса).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['auth'])) {
    $target = $_POST['_target'] ?? '';
    $action = $_POST['_action'] ?? '';
    $id = (int)($_POST['_id'] ?? 0);

    // Смена статуса проекта
    if ($action === 'change_status') {
        foreach ($_SESSION['projects'] as $k => $p) {
            if ($p['id'] == $id) {
                $current = $p['status'];
                $next = ($current === 'Активен') ? 'В ожидании' : (($current === 'В ожидании') ? 'Завершен' : 'Активен');
                $_SESSION['projects'][$k]['status'] = $next;
                $_SESSION['logs'][] = ['dt' => date('Y-m-d H:i:s'), 'msg' => "Статус ID $id изменен на $next"];
                break;
            }
        }
        header("Location: ?p=projects");
        exit;
    }

    // Добавление записи
    if ($action === 'add') {
        $id = count($_SESSION[$target]) + 1;
        $newItem = ['id' => $id] + $_POST['data'];
        if ($target === 'projects' && !isset($newItem['status'])) {
            $newItem['status'] = 'В ожидании';
        }
        $_SESSION[$target][] = $newItem;
        $_SESSION['logs'][] = ['dt' => date('Y-m-d H:i:s'), 'msg' => "Добавлено в $target"];
        header("Location: ?p=" . str_replace('project_resources', 'project', $target));
        exit;
    }

    // Удаление записи
    if ($action === 'delete' && $id > 0) {
        foreach ($_SESSION[$target] as $k => $v) {
            if ($v['id'] == $id) {
                unset($_SESSION[$target][$k]);
                $_SESSION[$target] = array_values($_SESSION[$target]);
                $_SESSION['logs'][] = ['dt' => date('Y-m-d H:i:s'), 'msg' => "Удалено ID $id из $target"];
                break;
            }
        }
        header("Location: ?p=" . str_replace('project_resources', 'project', $target));
        exit;
    }
}

// Если страница входа — выводим её отдельно (без шапки и меню).
if ($page === 'login') {
    ?>
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="UTF-8">
        <title>Aetheria Digital — Вход</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { 
                font-family: 'Segoe UI', sans-serif; 
                background: linear-gradient(135deg, #0b1b2a 0%, #1a365d 100%); 
                height: 100vh; 
                display: flex; 
                justify-content: center; 
                align-items: center; 
                overflow: hidden; 
            }
            .login-bg { 
                position: absolute; 
                width: 600px; 
                height: 600px; 
                background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%); 
                border-radius: 50%; 
                animation: pulseGlow 4s infinite ease-in-out; 
            }
            @keyframes pulseGlow {
                0% { transform: scale(0.8); opacity: 0.5; }
                50% { transform: scale(1.2); opacity: 0.8; }
                100% { transform: scale(0.8); opacity: 0.5; }
            }
            .login-box { 
                background: #fff; 
                padding: 40px; 
                border-radius: 24px; 
                width: 400px; 
                box-shadow: 0 25px 50px rgba(0,0,0,0.3); 
                text-align: center; 
                z-index: 10; 
                animation: slideInLeft 0.8s cubic-bezier(0.16, 1, 0.3, 1); 
            }
            @keyframes slideInLeft {
                from { opacity: 0; transform: translateX(-100px) scale(0.9); }
                to { opacity: 1; transform: translateX(0) scale(1); }
            }
            .login-box h2 { font-size: 26px; margin-bottom: 20px; color: #0f172a; }
            .form-group { margin-bottom: 20px; text-align: left; }
            .form-group label { display: block; font-size: 13px; font-weight: 500; color: #475569; }
            .form-control { 
                width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; 
                border-radius: 8px; font-size: 14px; 
            }
            .form-control:focus { border-color: #0f172a; outline: none; }
            .btn-primary { 
                width: 100%; padding: 12px; font-size: 15px; font-weight: 600; 
                background: #0f172a; color: #fff; border: none; border-radius: 6px; cursor: pointer; 
                transition: all 0.2s; 
            }
            .btn-primary:active { transform: scale(0.95); }
            .btn-primary:hover { background: #1e3a8a; }
            .login-error { color: #dc2626; background: #fef2f2; padding: 10px; border-radius: 6px; margin-bottom: 15px; }
        </style>
    </head>
    <body>
        <div class="login-bg"></div>
        <div class="login-box">
            <h2>Aetheria Digital</h2>
            <?php if (isset($login_error)): ?>
                <div class="login-error"><?= $login_error ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="form-group">
                    <label>Логин</label>
                    <input class="form-control" name="login" placeholder="admin" required>
                </div>
                <div class="form-group">
                    <label>Пароль</label>
                    <input class="form-control" type="password" name="pass" placeholder="•••••••" required>
                </div>
                <button class="btn-primary">Войти</button>
            </form>
            <p style="font-size: 12px; color: #94a3b8; margin-top: 16px;">Демо-доступ: admin / 123</p>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Основной HTML-код для авторизованных пользователей.
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aetheria Digital</title>
    <style>
        /* ========================================================== */
        /* ПРЕМИУМ ДИЗАЙН - AETHERIA DIGITAL v8.0                     */
        /* ========================================================== */
        * { margin:0; padding:0; box-sizing:border-box; }
        body { background:#f1f5f9; font-family:'Segoe UI', sans-serif; color:#0f172a; height:100vh; display:flex; flex-direction:column; }
        a { text-decoration:none; color:inherit; }
        
        /* ========================================================== */
        /* АНИМАЦИЯ ДЫХАНИЯ (АВАТАРКА) */
        /* ========================================================== */
        @keyframes breathGlow {
            0% { box-shadow: 0 0 0 0 rgba(255, 193, 7, 0.4); }
            50% { box-shadow: 0 0 12px 4px rgba(255, 193, 7, 0.2); }
            100% { box-shadow: 0 0 0 0 rgba(255, 193, 7, 0.4); }
        }
        
        /* ========================================================== */
        /* АНИМАЦИЯ НАВЕДЕНИЯ (КНОПКА ВЫХОДА) */
        /* ========================================================== */
        @keyframes hoverGlow {
            0% { box-shadow: 0 0 0 0 rgba(231, 76, 60, 0.5); }
            100% { box-shadow: 0 0 20px 4px rgba(231, 76, 60, 0.3); }
        }

        @keyframes slideUp { from { opacity:0; transform:translateY(20px); } to { opacity:1; transform:translateY(0); } }

        /* ========================================================== */
        /* ВЕРХНЯЯ ПАНЕЛЬ */
        /* ========================================================== */
        .topbar { 
            background:#0b1b2a; color:#e2e8f0; padding:0 30px; height:64px; 
            display:flex; justify-content:space-between; align-items:center; 
            border-bottom:3px solid #ffc107; flex-shrink:0; 
        }
        .brand { font-size:20px; font-weight:700; color:#ffc107; display:flex; align-items:center; gap:10px; }
        
        .user-panel { display:flex; align-items:center; gap:15px; font-size:14px; }
        .user-avatar { 
            background:#ffc107; color:#0b1b2a; width:36px; height:36px; border-radius:50%; 
            display:flex; justify-content:center; align-items:center; font-weight:700; 
            cursor:pointer; transition:0.2s; 
            animation: breathGlow 4s ease-in-out infinite; 
        }
        .user-name { font-weight:600; color:#fff; cursor:pointer; }
        .user-role { 
            background:rgba(255,255,255,0.1); padding:4px 12px; border-radius:20px; 
            font-size:12px; text-transform:uppercase; cursor:pointer; transition:0.2s; 
        }
        .btn-logout { 
            background:#e74c3c; color:#fff; padding:6px 14px; border-radius:6px; 
            font-size:12px; transition:0.2s; 
        }
        .btn-logout:hover { 
            background:#c0392b; 
            animation: hoverGlow 0.6s ease forwards; 
        }
        
        /* ========================================================== */
        /* СТРУКТУРА САЙТА */
        /* ========================================================== */
        .app-wrapper { display:flex; flex:1; overflow:hidden; }
        .sidebar { 
            width:250px; background:#fff; border-right:1px solid #e2e8f0; 
            padding:20px 0; overflow-y:auto; flex-shrink:0; 
        }
        .content-area { flex:1; padding:24px; overflow-y:auto; background:#f8fafc; }
        
        /* ========================================================== */
        /* МЕНЮ НАВИГАЦИИ */
        /* ========================================================== */
        .nav-section { margin-bottom:24px; }
        .nav-title { padding:0 20px 8px; font-size:11px; text-transform:uppercase; color:#94a3b8; font-weight:600; letter-spacing:1px; }
        .nav-item { 
            display:flex; align-items:center; gap:12px; padding:10px 20px; 
            color:#64748b; transition:0.2s; border-left:3px solid transparent; font-weight:500; 
            cursor:pointer; 
        }
        .nav-item:active { transform:scale(0.95); }
        .nav-item:hover { background:#f1f5f9; color:#0f172a; transform:translateX(4px); }
        .nav-item.active { background:#eff6ff; color:#1e3a8a; border-left-color:#1e3a8a; }
        .nav-item span { font-size:16px; font-weight:700; }
        
        /* ========================================================== */
        /* КАРТОЧКИ И ТАБЛИЦЫ */
        /* ========================================================== */
        .card { 
            background:#fff; border-radius:16px; padding:24px; box-shadow:0 1px 3px rgba(0,0,0,0.06); 
            margin-bottom:24px; border:1px solid #e2e8f0; animation:slideUp 0.4s ease; 
        }
        .card:hover { box-shadow:0 4px 12px rgba(0,0,0,0.08); }
        .card-header { 
            display:flex; justify-content:space-between; align-items:center; 
            border-bottom:1px solid #e2e8f0; padding-bottom:16px; margin-bottom:20px; flex-wrap:wrap; gap:10px; 
        }
        .card h3 { font-size:18px; font-weight:600; color:#0f172a; }
        
        table { width:100%; border-collapse:collapse; font-size:14px; }
        th { 
            background:#f8fafc; padding:12px 16px; text-align:left; font-weight:600; color:#475569; 
            border-bottom:2px solid #e2e8f0; text-transform:uppercase; font-size:12px; letter-spacing:0.5px; 
        }
        td { padding:12px 16px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
        tr:last-child td { border-bottom:none; }
        
        /* ========================================================== */
        /* КНОПКИ */
        /* ========================================================== */
        .btn { 
            display:inline-block; padding:8px 16px; border:none; border-radius:6px; font-weight:600; 
            font-size:13px; cursor:pointer; transition:0.2s; 
        }
        .btn:active { transform:scale(0.95); }
        .btn-primary { background:#0f172a; color:#fff; }
        .btn-success { background:#22c55e; color:#fff; }
        .btn-danger { background:#ef4444; color:#fff; }
        .btn-sm { padding:4px 12px; font-size:12px; }
        .btn:hover { transform:translateY(-2px); box-shadow:0 4px 6px -1px rgba(0,0,0,0.1); }
        
        /* ========================================================== */
        /* СТАТИСТИКА */
        /* ========================================================== */
        .stats-row { 
            display:grid; grid-template-columns:repeat(auto-fit, minmax(160px,1fr)); gap:16px; margin-bottom:20px; 
        }
        .stat-box { 
            background:#f8fafc; padding:16px; border-radius:8px; border-left:4px solid #0f172a; 
            cursor:pointer; transition:0.2s; display:block; text-decoration:none; color:inherit; 
        }
        .stat-box:active { transform:scale(0.95); }
        .stat-box:hover { background:#f1f5f9; transform:translateY(-3px); }
        .stat-box .num { font-size:28px; font-weight:700; color:#0f172a; }
        .stat-box .lbl { font-size:12px; color:#64748b; text-transform:uppercase; }
        
        /* ========================================================== */
        /* ФОРМЫ */
        /* ========================================================== */
        .form-row { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
        .form-group { margin-bottom:16px; }
        .form-group label { display:block; font-size:13px; font-weight:500; margin-bottom:6px; color:#475569; }
        .form-control { 
            width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:6px; font-size:14px; 
            transition:0.2s; background:#fff; 
        }
        .form-control:focus { border-color:#0f172a; outline:none; box-shadow:0 0 0 3px rgba(15,23,42,0.1); }
        .btn-group { display:flex; gap:12px; flex-wrap:wrap; margin-top:12px; }
        
        /* ========================================================== */
        /* ПЛАШКИ СТАТУСОВ */
        /* ========================================================== */
        .status-badge { 
            display:inline-block; padding:4px 14px; border-radius:20px; font-size:12px; font-weight:600; 
            cursor:pointer; transition:0.2s; border:none; 
        }
        .status-badge:active { transform:scale(0.95); }
        .status-active { background:#dcfce7; color:#16a34a; }
        .status-waiting { background:#fef9c3; color:#854d0e; }
        .status-finished { background:#fee2e2; color:#dc2626; }
        
        /* ========================================================== */
        /* СТИЛИ ДЛЯ ПРОФИЛЯ */
        /* ========================================================== */
        .profile-stats { 
            display:grid; grid-template-columns:repeat(auto-fit, minmax(160px,1fr)); gap:16px; 
        }
        .profile-stat { 
            background:#f8fafc; padding:16px; border-radius:8px; border-left:4px solid #0f172a; 
        }
        .profile-stat .val { font-size:20px; font-weight:700; color:#0f172a; margin-top:4px; }
        .profile-stat .lbl { font-size:12px; color:#64748b; text-transform:uppercase; }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="brand">[A] Aetheria Digital</div>
        <div class="user-panel">
            <a href="?p=profile" class="user-avatar"><?= mb_substr($_SESSION['auth']['fio'] ?? 'Г', 0, 1) ?></a>
            <span class="user-name"><?= htmlspecialchars($_SESSION['auth']['fio'] ?? '') ?></span>
            <a href="?p=profile" style="text-decoration:none; color:inherit;">
                <span class="user-role"><?= htmlspecialchars($_SESSION['auth']['role'] ?? '') ?></span>
            </a>
            <a href="?act=logout" class="btn-logout">Выход</a>
        </div>
    </header>
    
    <div class="app-wrapper">
        <nav class="sidebar">
            <div class="nav-section"><div class="nav-title">ОБЗОР</div>
                <a class="nav-item <?= $page === 'dashboard' ? 'active' : '' ?>" href="?p=dashboard"><span>[Dash]</span> Дашборд</a>
            </div>
            <div class="nav-section"><div class="nav-title">УПРАВЛЕНИЕ</div>
                <a class="nav-item <?= ($page === 'projects' || $page === 'project') ? 'active' : '' ?>" href="?p=projects"><span>[Proj]</span> Проекты</a>
                <a class="nav-item <?= $page === 'customers' ? 'active' : '' ?>" href="?p=customers"><span>[Cust]</span> Заказчики</a>
            </div>
            <div class="nav-section"><div class="nav-title">РЕСУРСЫ</div>
                <a class="nav-item <?= $page === 'employees' ? 'active' : '' ?>" href="?p=employees"><span>[Emp]</span> Сотрудники</a>
                <a class="nav-item <?= $page === 'contractors' ? 'active' : '' ?>" href="?p=contractors"><span>[Contr]</span> Подрядчики</a>
                <a class="nav-item <?= $page === 'equipment' ? 'active' : '' ?>" href="?p=equipment"><span>[Equip]</span> Оборудование</a>
                <a class="nav-item <?= $page === 'services' ? 'active' : '' ?>" href="?p=services"><span>[Serv]</span> Услуги</a>
            </div>
            <div class="nav-section"><div class="nav-title">СИСТЕМА</div>
                <a class="nav-item <?= $page === 'logs' ? 'active' : '' ?>" href="?p=logs"><span>[Log]</span> Журнал</a>
                <a class="nav-item <?= $page === 'profile' ? 'active' : '' ?>" href="?p=profile"><span>[User]</span> Профиль</a>
            </div>
        </nav>
        
        <main class="content-area">
            <div class="container">
                <?php 
                
                // ==========================================================
                // СТРАНИЦА DASHBOARD
                // ==========================================================
                if ($page === 'dashboard') { ?>
                    <div class="card">
                        <div class="card-header"><h3>[Dash] Дашборд</h3></div>
                        <div class="stats-row">
                            <a href="?p=projects" class="stat-box"><div class="lbl">Проектов</div><div class="num"><?= count($_SESSION['projects']) ?></div></a>
                            <a href="?p=employees" class="stat-box"><div class="lbl">Сотрудников</div><div class="num"><?= count($_SESSION['employees']) ?></div></a>
                            <a href="?p=contractors" class="stat-box"><div class="lbl">Подрядчиков</div><div class="num"><?= count($_SESSION['contractors']) ?></div></a>
                            <a href="?p=equipment" class="stat-box"><div class="lbl">Оборудования</div><div class="num"><?= count($_SESSION['equipment']) ?></div></a>
                            <a href="?p=services" class="stat-box"><div class="lbl">Услуг</div><div class="num"><?= count($_SESSION['services']) ?></div></a>
                        </div>
                    </div>
                <?php } 
                
                // ==========================================================
                // СТРАНИЦА PROJECTS
                // ==========================================================
                if ($page === 'projects') { ?>
                    <div class="card">
                        <div class="card-header">
                            <h3>[Proj] Управление проектами</h3>
                            <a class="btn btn-success btn-sm" href="?p=projects&act=add">+ Создать проект</a>
                        </div>
                        <?php if ($act === 'add'): ?>
                            <form method="POST">
                                <input type="hidden" name="_target" value="projects">
                                <input type="hidden" name="_action" value="add">
                                <div class="form-row">
                                    <div class="form-group"><label>Название проекта</label><input class="form-control" name="data[name]" required></div>
                                </div>
                                <div class="form-group"><label>Описание</label><textarea class="form-control" name="data[desc]" rows="3"></textarea></div>
                                <div class="btn-group">
                                    <button class="btn btn-primary">Сохранить</button>
                                    <a class="btn btn-sm" href="?p=projects" style="background:#e2e8f0;">Отмена</a>
                                </div>
                            </form>
                        <?php else: ?>
                            <table>
                                <thead><tr><th>Проект</th><th>Статус</th><th>Действия</th></tr></thead>
                                <tbody>
                                <?php foreach($_SESSION['projects'] as $p): ?>
                                <tr>
                                    <td><b><?= htmlspecialchars($p['name'] ?? 'Без названия') ?></b></td>
                                    <td>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="_target" value="projects">
                                            <input type="hidden" name="_action" value="change_status">
                                            <input type="hidden" name="_id" value="<?= $p['id'] ?>">
                                            <button class="status-badge 
                                                <?= ($p['status'] === 'Активен') ? 'status-active' : (($p['status'] === 'В ожидании') ? 'status-waiting' : 'status-finished') ?>">
                                                <?= $p['status'] ?>
                                            </button>
                                        </form>
                                    </td>
                                    <td>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="_target" value="projects">
                                            <input type="hidden" name="_action" value="delete">
                                            <input type="hidden" name="_id" value="<?= $p['id'] ?>">
                                            <button class="btn btn-danger btn-sm" onclick="return confirm('Удалить проект?')">[X]</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                <?php }

                // ==========================================================
                // СТРАНИЦА CUSTOMERS
                // ==========================================================
                if ($page === 'customers') { ?>
                    <div class="card">
                        <div class="card-header"><h3>[Cust] Заказчики</h3>
                        <a class="btn btn-success btn-sm" href="?p=customers&act=add">+ Добавить</a>
                        </div>
                        <?php if ($act === 'add'): ?>
                            <form method="POST">
                                <input type="hidden" name="_target" value="customers">
                                <input type="hidden" name="_action" value="add">
                                <div class="form-row">
                                    <div class="form-group"><label>Название</label><input class="form-control" name="data[name]" required></div>
                                    <div class="form-group"><label>ИНН</label><input class="form-control" name="data[inn]" required></div>
                                </div>
                                <div class="btn-group">
                                    <button class="btn btn-primary">Сохранить</button>
                                    <a class="btn btn-sm" href="?p=customers" style="background:#e2e8f0;">Отмена</a>
                                </div>
                            </form>
                        <?php else: ?>
                            <table>
                                <thead><tr><th>Название</th><th>ИНН</th><th>Действия</th></tr></thead>
                                <tbody>
                                <?php foreach($_SESSION['customers'] as $c): ?>
                                <tr>
                                    <td><b><?= htmlspecialchars($c['name'] ?? '') ?></b></td>
                                    <td><?= htmlspecialchars($c['inn'] ?? '') ?></td>
                                    <td>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="_target" value="customers">
                                            <input type="hidden" name="_action" value="delete">
                                            <input type="hidden" name="_id" value="<?= $c['id'] ?>">
                                            <button class="btn btn-danger btn-sm" onclick="return confirm('Удалить заказчика?')">[X]</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                <?php }

                // ==========================================================
                // СТРАНИЦА EMPLOYEES
                // ==========================================================
                if ($page === 'employees') { ?>
                    <div class="card">
                        <div class="card-header"><h3>[Emp] Сотрудники</h3>
                        <a class="btn btn-success btn-sm" href="?p=employees&act=add">+ Нанять</a>
                        </div>
                        <?php if ($act === 'add'): ?>
                            <form method="POST">
                                <input type="hidden" name="_target" value="employees">
                                <input type="hidden" name="_action" value="add">
                                <div class="form-row">
                                    <div class="form-group"><label>Фамилия</label><input class="form-control" name="data[lname]" required></div>
                                    <div class="form-group"><label>Имя</label><input class="form-control" name="data[fname]" required></div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group"><label>Должность</label><input class="form-control" name="data[pos]" required></div>
                                    <div class="form-group"><label>Оклад</label><input class="form-control" type="number" name="data[salary]" required></div>
                                </div>
                                <div class="btn-group">
                                    <button class="btn btn-primary">Сохранить</button>
                                    <a class="btn btn-sm" href="?p=employees" style="background:#e2e8f0;">Отмена</a>
                                </div>
                            </form>
                        <?php else: ?>
                            <table>
                                <thead><tr><th>ФИО</th><th>Должность</th><th>Оклад</th><th>Действия</th></tr></thead>
                                <tbody>
                                <?php foreach($_SESSION['employees'] as $e): ?>
                                <tr>
                                    <td><b><?= htmlspecialchars(($e['lname'] ?? '') . ' ' . ($e['fname'] ?? '')) ?></b></td>
                                    <td><?= htmlspecialchars($e['pos'] ?? '') ?></td>
                                    <td><?= number_format((float)($e['salary'] ?? 0), 2) ?> руб.</td>
                                    <td>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="_target" value="employees">
                                            <input type="hidden" name="_action" value="delete">
                                            <input type="hidden" name="_id" value="<?= $e['id'] ?>">
                                            <button class="btn btn-danger btn-sm" onclick="return confirm('Уволить сотрудника?')">[X]</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                <?php }

                // ==========================================================
                // СТРАНИЦА CONTRACTORS
                // ==========================================================
                if ($page === 'contractors') { ?>
                    <div class="card">
                        <div class="card-header"><h3>[Contr] Подрядчики</h3>
                        <a class="btn btn-success btn-sm" href="?p=contractors&act=add">+ Добавить</a>
                        </div>
                        <?php if ($act === 'add'): ?>
                            <form method="POST">
                                <input type="hidden" name="_target" value="contractors">
                                <input type="hidden" name="_action" value="add">
                                <div class="form-row">
                                    <div class="form-group"><label>ФИО</label><input class="form-control" name="data[lname]" required></div>
                                    <div class="form-group"><label>Услуга</label><input class="form-control" name="data[service]" required></div>
                                </div>
                                <div class="form-group"><label>Цена</label><input class="form-control" type="number" name="data[price]" required></div>
                                <div class="btn-group">
                                    <button class="btn btn-primary">Сохранить</button>
                                    <a class="btn btn-sm" href="?p=contractors" style="background:#e2e8f0;">Отмена</a>
                                </div>
                            </form>
                        <?php else: ?>
                            <table>
                                <thead><tr><th>ФИО</th><th>Услуга</th><th>Цена</th><th>Действия</th></tr></thead>
                                <tbody>
                                <?php foreach($_SESSION['contractors'] as $c): ?>
                                <tr>
                                    <td><b><?= htmlspecialchars(($c['lname'] ?? '') . ' ' . ($c['fname'] ?? '')) ?></b></td>
                                    <td><?= htmlspecialchars($c['service'] ?? '') ?></td>
                                    <td><?= number_format((float)($c['price'] ?? 0), 2) ?> руб.</td>
                                    <td>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="_target" value="contractors">
                                            <input type="hidden" name="_action" value="delete">
                                            <input type="hidden" name="_id" value="<?= $c['id'] ?>">
                                            <button class="btn btn-danger btn-sm" onclick="return confirm('Удалить подрядчика?')">[X]</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                <?php }

                // ==========================================================
                // СТРАНИЦА EQUIPMENT
                // ==========================================================
                if ($page === 'equipment') { ?>
                    <div class="card">
                        <div class="card-header"><h3>[Equip] Оборудование</h3>
                        <a class="btn btn-success btn-sm" href="?p=equipment&act=add">+ Добавить</a>
                        </div>
                        <?php if ($act === 'add'): ?>
                            <form method="POST">
                                <input type="hidden" name="_target" value="equipment">
                                <input type="hidden" name="_action" value="add">
                                <div class="form-row">
                                    <div class="form-group"><label>Название</label><input class="form-control" name="data[name]" required></div>
                                    <div class="form-group"><label>Цена</label><input class="form-control" type="number" name="data[price]" required></div>
                                </div>
                                <div class="btn-group">
                                    <button class="btn btn-primary">Сохранить</button>
                                    <a class="btn btn-sm" href="?p=equipment" style="background:#e2e8f0;">Отмена</a>
                                </div>
                            </form>
                        <?php else: ?>
                            <table>
                                <thead><tr><th>Название</th><th>Цена</th><th>Действия</th></tr></thead>
                                <tbody>
                                <?php foreach($_SESSION['equipment'] as $eq): ?>
                                <tr>
                                    <td><b><?= htmlspecialchars($eq['name'] ?? '') ?></b></td>
                                    <td><?= number_format((float)($eq['price'] ?? 0), 2) ?> руб.</td>
                                    <td>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="_target" value="equipment">
                                            <input type="hidden" name="_action" value="delete">
                                            <input type="hidden" name="_id" value="<?= $eq['id'] ?>">
                                            <button class="btn btn-danger btn-sm" onclick="return confirm('Удалить оборудование?')">[X]</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                <?php }

                // ==========================================================
                // СТРАНИЦА SERVICES
                // ==========================================================
                if ($page === 'services') { ?>
                    <div class="card">
                        <div class="card-header"><h3>[Serv] Услуги</h3>
                        <a class="btn btn-success btn-sm" href="?p=services&act=add">+ Добавить</a>
                        </div>
                        <?php if ($act === 'add'): ?>
                            <form method="POST">
                                <input type="hidden" name="_target" value="services">
                                <input type="hidden" name="_action" value="add">
                                <div class="form-row">
                                    <div class="form-group"><label>Название</label><input class="form-control" name="data[name]" required></div>
                                    <div class="form-group"><label>Цена</label><input class="form-control" type="number" name="data[price]" required></div>
                                </div>
                                <div class="btn-group">
                                    <button class="btn btn-primary">Сохранить</button>
                                    <a class="btn btn-sm" href="?p=services" style="background:#e2e8f0;">Отмена</a>
                                </div>
                            </form>
                        <?php else: ?>
                            <table>
                                <thead><tr><th>Название</th><th>Цена</th><th>Действия</th></tr></thead>
                                <tbody>
                                <?php foreach($_SESSION['services'] as $s): ?>
                                <tr>
                                    <td><b><?= htmlspecialchars($s['name'] ?? '') ?></b></td>
                                    <td><?= number_format((float)($s['price'] ?? 0), 2) ?> руб.</td>
                                    <td>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="_target" value="services">
                                            <input type="hidden" name="_action" value="delete">
                                            <input type="hidden" name="_id" value="<?= $s['id'] ?>">
                                            <button class="btn btn-danger btn-sm" onclick="return confirm('Удалить услугу?')">[X]</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                <?php }

                // ==========================================================
                // СТРАНИЦА LOGS
                // ==========================================================
                if ($page === 'logs') { ?>
                    <div class="card">
                        <div class="card-header"><h3>[Log] Журнал</h3></div>
                        <div style="background:#f8fafc;padding:15px;border-radius:8px;font-size:13px;">
                            <?php foreach(array_reverse($_SESSION['logs']) as $l): ?>
                            <div style="border-bottom:1px solid #e2e8f0;padding:6px 0;">
                                <span style="color:#64748b;">[<?= $l['dt'] ?>]</span> <?= htmlspecialchars($l['msg'] ?? '') ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php }

                // ==========================================================
                // СТРАНИЦА PROFILE
                // ==========================================================
                if ($page === 'profile') { ?>
                    <div class="card">
                        <div class="card-header"><h3>[User] Профиль</h3>
                        <a class="btn btn-sm" href="?p=dashboard" style="background:#e2e8f0;">← На главную</a>
                        </div>
                        <div class="profile-stats">
                            <div class="profile-stat"><div class="lbl">ФИО</div><div class="val"><?= htmlspecialchars($_SESSION['auth']['fio'] ?? '') ?></div></div>
                            <div class="profile-stat"><div class="lbl">Роль</div><div class="val"><?= htmlspecialchars($_SESSION['auth']['role'] ?? '') ?></div></div>
                            <div class="profile-stat"><div class="lbl">Версия</div><div class="val">Aetheria Digital v8.0</div></div>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </main>
    </div>
</body>
</html>