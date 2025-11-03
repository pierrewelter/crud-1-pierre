<?php
require_once __DIR__ . '/db.php';

// Handle form submissions
$errors = [];

// Create or find user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_task') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $sector = trim($_POST['sector'] ?? '');
    $priority = $_POST['priority'] ?? '';

    // Validation
    if ($name === '') $errors[] = 'Nome é obrigatório.';
    if ($email === '') $errors[] = 'E-mail é obrigatório.';
    if ($description === '') $errors[] = 'Descrição é obrigatória.';
    if ($sector === '') $errors[] = 'Setor é obrigatório.';
    if (!in_array($priority, ['baixa','média','alta'])) $errors[] = 'Prioridade inválida.';

    if (empty($errors)) {
        // Insert or get user
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            $stmt = $pdo->prepare('INSERT INTO users (name,email) VALUES (:name,:email)');
            $stmt->execute([':name' => $name, ':email' => $email]);
            $user_id = $pdo->lastInsertId();
        } else {
            $user_id = $user['id'];
            // optionally update name
            $stmt = $pdo->prepare('UPDATE users SET name = :name WHERE id = :id');
            $stmt->execute([':name' => $name, ':id' => $user_id]);
        }

        // Insert task
        $stmt = $pdo->prepare('INSERT INTO tasks (user_id,description,sector,priority,date_created,status) VALUES (:user_id,:description,:sector,:priority,:date_created,:status)');
        $stmt->execute([
            ':user_id' => $user_id,
            ':description' => $description,
            ':sector' => $sector,
            ':priority' => $priority,
            ':date_created' => date('Y-m-d H:i:s'),
            ':status' => 'a fazer'
        ]);

        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Update task
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_task') {
    $task_id = (int)($_POST['task_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $priority = $_POST['priority'] ?? '';

    if ($task_id <= 0) $errors[] = 'Tarefa inválida.';
    if (!in_array($status, ['a fazer','fazendo','pronto'])) $errors[] = 'Status inválido.';
    if (!in_array($priority, ['baixa','média','alta'])) $errors[] = 'Prioridade inválida.';

    if (empty($errors)) {
        $stmt = $pdo->prepare('UPDATE tasks SET status = :status, priority = :priority WHERE id = :id');
        $stmt->execute([':status' => $status, ':priority' => $priority, ':id' => $task_id]);
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Fetch tasks grouped by status
$statuses = ['a fazer','fazendo','pronto'];
$tasks_by_status = [];
foreach ($statuses as $s) {
    $stmt = $pdo->prepare('SELECT t.*, u.name, u.email FROM tasks t JOIN users u ON u.id = t.user_id WHERE t.status = :status ORDER BY t.date_created DESC');
    $stmt->execute([':status' => $s]);
    $tasks_by_status[$s] = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Fetch all tasks for table
$stmt = $pdo->query('SELECT t.*, u.name FROM tasks t JOIN users u ON u.id = t.user_id ORDER BY t.date_created DESC');
$all_tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!doctype html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kanban - ToDo</title>
    <style>
        body{font-family:Arial,Helvetica,sans-serif;margin:20px;background:#f6f7fb}
        h1{margin-bottom:10px}
        form{background:#fff;padding:15px;border-radius:6px;box-shadow:0 1px 3px rgba(0,0,0,.1);max-width:800px}
        .grid{display:flex;gap:10px}
        .col{flex:1}
        .card{background:#fff;padding:10px;border-radius:6px;box-shadow:0 1px 2px rgba(0,0,0,.06)}
        .task{border-left:6px solid #ccc;padding:8px;margin-bottom:8px;background:#fff}
        .priority-baixa{border-color:green}
        .priority-média{border-color:orange}
        .priority-alta{border-color:red}
        .kanban{display:flex;gap:12px;margin-top:18px}
        .kanban-column{background:#fff;padding:10px;border-radius:6px;flex:1;min-height:200px}
        table{width:100%;border-collapse:collapse;margin-top:18px}
        th,td{border:1px solid #e6e6e6;padding:8px;text-align:left}
        .errors{color:#b10000}
        .btn{display:inline-block;padding:6px 10px;background:#2b6cb0;color:#fff;text-decoration:none;border-radius:4px}
        .small{font-size:12px;color:#666}
        select, input[type=text], input[type=email], textarea{width:100%;padding:8px;margin:4px 0 10px;border:1px solid #ddd;border-radius:4px}
    </style>
</head>
<body>
    <h1>Kanban - ToDo</h1>

    <?php if (!empty($errors)): ?>
        <div class="errors">
            <ul>
                <?php foreach ($errors as $e): ?>
                    <li><?php echo htmlspecialchars($e); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?php echo $_SERVER['PHP_SELF']; ?>">
        <input type="hidden" name="action" value="create_task">
        <div style="display:flex;gap:10px">
            <div style="flex:1">
                <label>Nome</label>
                <input type="text" name="name" required>
            </div>
            <div style="flex:1">
                <label>E-mail</label>
                <input type="email" name="email" required>
            </div>
        </div>
        <div style="display:flex;gap:10px">
            <div style="flex:2">
                <label>Descrição</label>
                <textarea name="description" rows="3" required></textarea>
            </div>
            <div style="flex:1">
                <label>Setor</label>
                <input type="text" name="sector" required>
                <label>Prioridade</label>
                <select name="priority" required>
                    <option value="">-- selecione --</option>
                    <option value="baixa">Baixa</option>
                    <option value="média">Média</option>
                    <option value="alta">Alta</option>
                </select>
            </div>
        </div>
        <div style="margin-top:8px">
            <button class="btn" type="submit">Cadastrar tarefa</button>
        </div>
    </form>

    <div class="kanban">
        <?php foreach ($statuses as $s): ?>
            <div class="kanban-column">
                <h3><?php echo htmlspecialchars($s); ?></h3>
                <?php foreach ($tasks_by_status[$s] as $task): ?>
                    <?php $pclass = 'priority-' . str_replace('é','e',$task['priority']); ?>
                    <div class="task <?php echo $pclass; ?>">
                        <strong><?php echo htmlspecialchars($task['description']); ?></strong>
                        <div class="small">Usuário: <?php echo htmlspecialchars($task['name']); ?> — Setor: <?php echo htmlspecialchars($task['sector']); ?></div>
                        <div class="small">Prioridade: <?php echo htmlspecialchars($task['priority']); ?> — Cadastrada: <?php echo htmlspecialchars($task['date_created']); ?></div>
                        <form method="post" style="margin-top:6px">
                            <input type="hidden" name="action" value="update_task">
                            <input type="hidden" name="task_id" value="<?php echo $task['id']; ?>">
                            <select name="status">
                                <option value="a fazer" <?php echo $task['status']==='a fazer'?'selected':''; ?>>a fazer</option>
                                <option value="fazendo" <?php echo $task['status']==='fazendo'?'selected':''; ?>>fazendo</option>
                                <option value="pronto" <?php echo $task['status']==='pronto'?'selected':''; ?>>pronto</option>
                            </select>
                            <select name="priority">
                                <option value="baixa" <?php echo $task['priority']==='baixa'?'selected':''; ?>>Baixa</option>
                                <option value="média" <?php echo $task['priority']==='média'?'selected':''; ?>>Média</option>
                                <option value="alta" <?php echo $task['priority']==='alta'?'selected':''; ?>>Alta</option>
                            </select>
                            <button class="btn" type="submit">Atualizar</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <h2>Todas as tarefas</h2>
    <table>
        <thead>
            <tr><th>ID</th><th>Descrição</th><th>Usuário</th><th>Setor</th><th>Prioridade</th><th>Status</th><th>Data</th></tr>
        </thead>
        <tbody>
            <?php foreach ($all_tasks as $t): ?>
                <tr>
                    <td><?php echo $t['id']; ?></td>
                    <td><?php echo htmlspecialchars($t['description']); ?></td>
                    <td><?php echo htmlspecialchars($t['name']); ?></td>
                    <td><?php echo htmlspecialchars($t['sector']); ?></td>
                    <td><?php echo htmlspecialchars($t['priority']); ?></td>
                    <td><?php echo htmlspecialchars($t['status']); ?></td>
                    <td><?php echo htmlspecialchars($t['date_created']); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

</body>
</html>
