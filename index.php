
<?php
// Inicia a sessão para armazenar dados entre requisições
session_start();

const API_URL = 'http://apiintranet.kryptonbpo.com.br/test-dev/exercise-1';

function buscarDadosApi(): array
{
    $json = false;

    if (ini_get('allow_url_fopen')) {
        $json = @file_get_contents(API_URL);
    }

    if ($json === false && function_exists('curl_init')) {
        $ch = curl_init(API_URL);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
        ]);
        $json = curl_exec($ch);
        curl_close($ch);
    }

    $dados = json_decode($json ?: '', true);

    if (!is_array($dados)) {
        return ['carros' => [], 'motores' => [], 'erro' => 'Nao foi possivel carregar os dados da API.'];
    }

    $dados['carros'] = $dados['carros'] ?? [];
    $dados['motores'] = $dados['motores'] ?? [];

    return $dados;
}

function h($valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function proximoId(array $itens): int
{
    $ids = array_column($itens, 'id');
    return $ids ? max($ids) + 1 : 1;
}

function buscarMotor(array $motores, int $id): ?array
{
    foreach ($motores as $motor) {
        if ((int) $motor['id'] === $id) {
            return $motor;
        }
    }

    return null;
}

function motorEmUso(array $carros, int $motorId): bool
{
    foreach ($carros as $carro) {
        if ((int) $carro['motor_id'] === $motorId) {
            return true;
        }
    }

    return false;
}

if (!isset($_SESSION['dados']) || isset($_GET['refresh'])) {
    $_SESSION['dados'] = buscarDadosApi();
}

$mensagem = null;
$tipoMensagem = 'success';

// Processa requisições POST para adicionar ou deletar carros
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';
    $dados = $_SESSION['dados'];

    // Adiciona um novo carro e motor
    if ($acao === 'adicionar') {
        $marca = trim($_POST['marca'] ?? '');
        $modelo = trim($_POST['modelo'] ?? '');
        $cor = trim($_POST['cor'] ?? '');
        $cilindros = (int) ($_POST['cilindros'] ?? 0);
        $posicionamento = trim($_POST['posicionamento_cilindros'] ?? '');
        $litragem = (int) ($_POST['litragem'] ?? 0);
        $observacao = trim($_POST['observacao'] ?? '');

        // Validação dos campos obrigatórios
        if ($marca === '' || $modelo === '' || $cor === '' || $cilindros <= 0 || $posicionamento === '' || $litragem <= 0) {
            $mensagem = 'Preencha todos os campos obrigatorios.';
            $tipoMensagem = 'danger';
        } else {
            $motorId = proximoId($dados['motores']);
            $carroId = proximoId($dados['carros']);

            // Adiciona o novo motor ao array
            $dados['motores'][] = [
                'id' => $motorId,
                'posicionamento_cilindros' => $posicionamento,
                'cilindros' => $cilindros,
                'litragem' => $litragem,
                'observacao' => $observacao !== '' ? $observacao : null,
            ];

            // Adiciona o novo carro ao array
            $dados['carros'][] = [
                'id' => $carroId,
                'marca' => $marca,
                'modelo' => $modelo,
                'cor' => $cor,
                'motor_id' => $motorId,
            ];

            // Atualiza os dados na sessão
            $_SESSION['dados'] = $dados;
            $mensagem = 'Carro adicionado com sucesso!';
        }
    }

    // Remove um carro e, se possível, o motor associado
    if ($acao === 'deletar') {
        $carroId = (int) ($_POST['carro_id'] ?? 0);
        $motorId = null;

        // Busca o motor associado ao carro a ser removido
        foreach ($dados['carros'] as $carro) {
            if ((int) $carro['id'] === $carroId) {
                $motorId = (int) $carro['motor_id'];
                break;
            }
        }

        // Remove o carro selecionado
        $dados['carros'] = array_values(array_filter($dados['carros'], function ($carro) use ($carroId) {
            return (int) $carro['id'] !== $carroId;
        }));

        // Remove o motor se não estiver mais em uso
        if ($motorId !== null && !motorEmUso($dados['carros'], $motorId)) {
            $dados['motores'] = array_values(array_filter($dados['motores'], function ($motor) use ($motorId) {
                return (int) $motor['id'] !== $motorId;
            }));
        }

        // Atualiza os dados na sessão
        $_SESSION['dados'] = $dados;
        $mensagem = 'Carro removido com sucesso!';
    }
}

// Recupera os dados atuais da sessão para exibir na página
$dados = $_SESSION['dados'];
$carros = $dados['carros'] ?? [];
$motores = $dados['motores'] ?? [];
$erroApi = $dados['erro'] ?? null;
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciador de Carros</title>
    <link rel="icon" type="image/png" href="img/favicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <!-- Navbar principal do site -->
    <nav class="navbar navbar-dark site-navbar">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1">
                <img src="img/favicon.png" alt="Logo" class="logo-menu">
                Carros e Motores
            </span>
        </div>
    </nav>

    <!-- Banner de apresentacao do gerenciador -->
    <section class="banner">
        <div>
            <h1>Gerenciador de Carros</h1>
            <p>Sistema simples para consultar, cadastrar e remover carros.</p>
        </div>
        <div class="losango azul"></div>
        <div class="losango verde"></div>
    </section>

    <!-- Conteudo principal contendo lista e formulario -->
    <div class="container caixa-principal mb-5">
        <div class="row">
            <!-- Painel de listagem de carros -->
            <div class="col-md-6 mb-4">
                <div class="card painel-card">
                    <div class="card-header titulo-card azul-card">
                        <h5 class="mb-0">Lista de Carros</h5>
                    </div>
                    <div class="card-body">
                        <a href="?refresh=1" class="btn botao-azul mb-3 btn-sm">
                            Atualizar
                        </a>

                        <?php if ($erroApi): ?>
                            <div class="alert alert-danger"><?= h($erroApi) ?></div>
                        <?php endif; ?>

                        <div id="carrosList">
                            <?php if (!$carros): ?>
                                <p class="text-muted text-center">Sem carros</p>
                            <?php endif; ?>

                            <?php foreach ($carros as $carro): ?>
                                <?php $motor = buscarMotor($motores, (int) $carro['motor_id']); ?>
                                <div class="carro-item mb-2">
                                    <h5><?= h($carro['marca']) ?> <?= h($carro['modelo']) ?></h5>
                                    <p>Cor: <?= h($carro['cor']) ?></p>
                                    <?php if ($motor): ?>
                                        <p>Motor: <?= h($motor['cilindros']) ?> cil - <?= h($motor['litragem']) ?>cc</p>
                                    <?php else: ?>
                                        <p>Motor: N/A</p>
                                    <?php endif; ?>

                                    <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#detailsModal<?= h($carro['id']) ?>">
                                        Ver
                                    </button>

                                    <form method="post" class="d-inline" onsubmit="return confirm('Deletar este carro?');">
                                        <input type="hidden" name="acao" value="deletar">
                                        <input type="hidden" name="carro_id" value="<?= h($carro['id']) ?>">
                                        <button type="submit" class="btn btn-sm btn-danger">Deletar</button>
                                    </form>
                                </div>

                                <!-- Modal de detalhes do carro -->
                                <div class="modal fade" id="detailsModal<?= h($carro['id']) ?>" tabindex="-1">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header modal-topo">
                                                <h5 class="modal-title"><?= h($carro['marca']) ?> <?= h($carro['modelo']) ?></h5>
                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <p><b>ID:</b> <?= h($carro['id']) ?></p>
                                                <p><b>Marca:</b> <?= h($carro['marca']) ?></p>
                                                <p><b>Modelo:</b> <?= h($carro['modelo']) ?></p>
                                                <p><b>Cor:</b> <?= h($carro['cor']) ?></p>
                                                <hr>
                                                <h6>Motor</h6>

                                                <?php if ($motor): ?>
                                                    <p><b>ID:</b> <?= h($motor['id']) ?></p>
                                                    <p><b>Cilindros:</b> <?= h($motor['cilindros']) ?></p>
                                                    <p><b>Posicionamento:</b> <?= h($motor['posicionamento_cilindros']) ?></p>
                                                    <p><b>Litragem:</b> <?= h($motor['litragem']) ?>cc</p>
                                                    <?php if (!empty($motor['observacao'])): ?>
                                                        <p><b>Obs:</b> <?= h($motor['observacao']) ?></p>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <p>Motor nao encontrado</p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Painel de formulario para cadastrar novo carro -->
            <div class="col-md-6 mb-4">
                <div class="card painel-card">
                    <div class="card-header titulo-card verde-card">
                        <h5 class="mb-0">Adicionar Carro</h5>
                    </div>
                    <div class="card-body">
                        <form method="post" id="formCarro">
                            <input type="hidden" name="acao" value="adicionar">

                            <div class="mb-3">
                                <label for="marca" class="form-label">Marca</label>
                                <input type="text" class="form-control" id="marca" name="marca" required>
                            </div>

                            <div class="mb-3">
                                <label for="modelo" class="form-label">Modelo</label>
                                <input type="text" class="form-control" id="modelo" name="modelo" required>
                            </div>

                            <div class="mb-3">
                                <label for="cor" class="form-label">Cor</label>
                                <input type="text" class="form-control" id="cor" name="cor" required>
                            </div>

                            <div class="mb-3">
                                <label for="cilindros" class="form-label">Cilindros do motor</label>
                                <input type="number" min="1" class="form-control" id="cilindros" name="cilindros" required>
                            </div>

                            <div class="mb-3">
                                <label for="posicionamento_cilindros" class="form-label">Posicionamento dos cilindros</label>
                                <input type="text" class="form-control" id="posicionamento_cilindros" name="posicionamento_cilindros" required>
                            </div>

                            <div class="mb-3">
                                <label for="litragem" class="form-label">Litragem</label>
                                <input type="number" min="1" class="form-control" id="litragem" name="litragem" required>
                            </div>

                            <div class="mb-3">
                                <label for="observacao" class="form-label">Observacao</label>
                                <input type="text" class="form-control" id="observacao" name="observacao">
                            </div>

                            <button type="submit" class="btn botao-verde w-100">
                                + Adicionar
                            </button>
                        </form>

                        <!-- Mensagem de feedback para o usuario -->
                        <div id="formMessage" class="mt-3">
                            <?php if ($mensagem): ?>
                                <div class="alert alert-<?= h($tipoMensagem) ?>"><?= h($mensagem) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Rodape da pagina -->
    <footer class="rodape">
        <p>Projeto teste - Gerenciador de Carros</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
