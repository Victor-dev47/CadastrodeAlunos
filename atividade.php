<?php
session_start();

if (!isset($_SESSION['nomes'])) {
    $_SESSION['nomes']  = array();
    $_SESSION['idades'] = array();
    $_SESSION['cursos'] = array();
    $_SESSION['notas']  = array();
}

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function normaliza_float($s) {
    $s = trim(str_replace(',', '.', $s));
    if ($s === '' || !is_numeric($s)) return null;
    return (float)$s;
}

$mensagem = "";
$buscaResultado = null;
$mediaTurma = null;


if (isset($_POST['acao'])) {
    switch ($_POST['acao']) {
        case 'cadastrar':
            if (count($_SESSION['nomes']) >= 10) {
                $mensagem = "Limite de 10 alunos atingido!";
            } else {
                $nome  = trim((isset($_POST['nome'])  ? $_POST['nome']  : ""));
                $idade = trim((isset($_POST['idade']) ? $_POST['idade'] : ""));
                $curso = trim((isset($_POST['curso']) ? $_POST['curso'] : ""));
                $notaS = trim((isset($_POST['nota'])  ? $_POST['nota']  : ""));

                $erros = array();
                if ($nome === "")  $erros[] = "Informe o nome.";
                if ($curso === "") $erros[] = "Informe o curso.";

                $idadeInt = filter_var($idade, FILTER_VALIDATE_INT);
                if ($idadeInt === false || $idadeInt < 0) $erros[] = "Idade deve ser um inteiro ≥ 0.";

                $nota = normaliza_float($notaS);
                if ($nota === null || $nota < 0 || $nota > 10) $erros[] = "Nota deve ser um número entre 0 e 10.";

                if (empty($erros)) {
                    $_SESSION['nomes'][]  = $nome;
                    $_SESSION['idades'][] = (int)$idadeInt;
                    $_SESSION['cursos'][] = $curso;
                    $_SESSION['notas'][]  = (float)$nota;
                    $mensagem = "Aluno cadastrado com sucesso!";
                } else {
                    $mensagem = implode(" ", $erros);
                }
            }
            break;

        case 'buscar':
            $nomeBusca = trim((isset($_POST['nome_busca']) ? $_POST['nome_busca'] : ""));
            if ($nomeBusca === "") {
                $mensagem = "Informe um nome para buscar.";
            } else {
               
                $indice = null;
                foreach ($_SESSION['nomes'] as $i => $n) {
                    if (strcasecmp($n, $nomeBusca) === 0) {
                        $indice = $i;
                        break;
                    }
                }
                if ($indice !== null) {
                    $buscaResultado = array(
                        'nome'  => $_SESSION['nomes'][$indice],
                        'idade' => $_SESSION['idades'][$indice],
                        'curso' => $_SESSION['cursos'][$indice],
                        'nota'  => $_SESSION['notas'][$indice],
                    );
                } else {
                    $mensagem = "Aluno não encontrado.";
                }
            }
            break;

        case 'media':
            if (empty($_SESSION['notas'])) {
                $mensagem = "Não há alunos cadastrados para calcular a média.";
            } else {
                $soma = 0;
                foreach ($_SESSION['notas'] as $n) {
                    $soma += $n;
                }
                $mediaTurma = $soma / count($_SESSION['notas']);
            }
            break;

        case 'excluir':
            $idx = isset($_POST['index']) ? intval($_POST['index']) : null;
            if ($idx !== null && isset($_SESSION['nomes'][$idx])) {
                array_splice($_SESSION['nomes'], $idx, 1);
                array_splice($_SESSION['idades'], $idx, 1);
                array_splice($_SESSION['cursos'], $idx, 1);
                array_splice($_SESSION['notas'], $idx, 1);
                $mensagem = "Aluno excluído com sucesso.";
            } else {
                $mensagem = "Índice inválido para exclusão.";
            }
            break;

        case 'sair':
            session_destroy();
            header('Location: ' . $_SERVER['PHP_SELF']);
            exit;
            break;
    }
}

?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Cadastro de Alunos</title>
    <link rel="stylesheet" type="text/css" href="style.css">
</head>
<body>
    <h1>Cadastro de Alunos</h1>

  
    <ul>
        <li><a href="<?php echo $_SERVER['PHP_SELF']; ?>">Cadastrar aluno</a></li>
        <li><a href="?menu=listar">Listar alunos</a></li>
        <li><a href="?menu=buscar">Buscar aluno pelo nome</a></li>
        <li><a href="?menu=media">Calcular média da turma</a></li>
        <li><a href="?menu=sair">Sair</a></li>
    </ul>

    <?php if ($mensagem !== ""): ?>
        <p><?php echo h($mensagem); ?></p>
    <?php endif; ?>

    <?php
 
    $menu = isset($_GET['menu']) ? $_GET['menu'] : '';
    ?>

    <?php if ($menu === '' || $menu === 'cadastrar'): ?>
        <form method="post">
            <input type="hidden" name="acao" value="cadastrar">
            <label>Nome: <input type="text" name="nome"></label><br>
            <label>Idade: <input type="text" name="idade"></label><br>
            <label>Curso: <input type="text" name="curso"></label><br>
            <label>Nota: <input type="text" name="nota"></label><br>
            <button type="submit">Cadastrar</button>
        </form>
    <?php endif; ?>

    <?php if ($menu === '' || $menu === 'listar'): ?>
        <?php if (!empty($_SESSION['nomes'])): ?>
            <h2>Alunos Cadastrados</h2>
            <table border="1" cellpadding="4" cellspacing="0">
                <tr><th>#</th><th>Nome</th><th>Idade</th><th>Curso</th><th>Nota</th></tr>
                <?php foreach ($_SESSION['nomes'] as $i => $n): ?>
                    <tr>
                        <td><?php echo $i+1; ?></td>
                        <td><?php echo h($n); ?></td>
                        <td><?php echo h($_SESSION['idades'][$i]); ?></td>
                        <td><?php echo h($_SESSION['cursos'][$i]); ?></td>
                        <td><?php echo h($_SESSION['notas'][$i]); ?></td>
                        <td>
                            <form method="post" style="display:inline">
                                <input type="hidden" name="acao" value="excluir">
                                <input type="hidden" name="index" value="<?php echo $i; ?>">
                                <button type="submit" onclick="return confirm('Confirma exclusão?');">Excluir</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php else: ?>
            <p>Não há registros para exibição.</p>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($menu === 'buscar'): ?>
        <form method="post">
            <input type="hidden" name="acao" value="buscar">
            <label>Nome do aluno: <input type="text" name="nome_busca"></label>
            <button type="submit">Buscar</button>
        </form>

        <?php if ($buscaResultado !== null): ?>
            <h2>Resultado da Busca</h2>
            <p>Nome: <?php echo h($buscaResultado['nome']); ?></p>
            <p>Idade: <?php echo h($buscaResultado['idade']); ?></p>
            <p>Curso: <?php echo h($buscaResultado['curso']); ?></p>
            <p>Nota: <?php echo h($buscaResultado['nota']); ?></p>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($menu === 'media'): ?>
        <form method="post">
            <input type="hidden" name="acao" value="media">
            <button type="submit">Calcular média</button>
        </form>
        <?php if ($mediaTurma !== null): ?>
            <p>Média da turma: <?php echo number_format($mediaTurma, 2); ?></p>
        <?php endif; ?>
    <?php endif; ?>

</body>
</html>
