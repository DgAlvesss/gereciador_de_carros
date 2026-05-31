const http = require('http');
const fs = require('fs');
const path = require('path');
const url = require('url');

// Porta padrão para o servidor local
const PORT = 5501;

// Tipos MIME suportados para servir arquivos estáticos
const MIME_TYPES = {
    '.html': 'text/html; charset=utf-8',
    '.css': 'text/css',
    '.js': 'text/javascript',
    '.json': 'application/json',
    '.png': 'image/png',
    '.jpg': 'image/jpeg',
    '.gif': 'image/gif',
    '.svg': 'image/svg+xml'
};

// Cria servidor HTTP simples para servir arquivos do diretório atual
const server = http.createServer((req, res) => {
    // Adicionar headers para CORS para permitir testes em diferentes origens
    res.setHeader('Access-Control-Allow-Origin', '*');
    res.setHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
    res.setHeader('Access-Control-Allow-Headers', 'Content-Type');

    // Responder a requisições OPTIONS sem conteúdo
    if (req.method === 'OPTIONS') {
        res.writeHead(204);
        res.end();
        return;
    }

    // Mapear rota / para index.html e montar caminho absoluto
    let filePath = req.url === '/' ? '/index.html' : req.url;
    filePath = path.join(__dirname, filePath);

    const ext = path.extname(filePath).toLowerCase();
    const mimeType = MIME_TYPES[ext] || 'text/plain';

    // Prevenir ataques de path traversal garantindo que o arquivo esteja no diretório atual
    if (!filePath.startsWith(path.join(__dirname))) {
        res.writeHead(403, { 'Content-Type': 'text/plain' });
        res.end('Acesso proibido');
        return;
    }

    // Ler o arquivo solicitado e retornar seu conteúdo
    fs.readFile(filePath, (err, content) => {
        if (err) {
            res.writeHead(404, { 'Content-Type': 'text/plain; charset=utf-8' });
            res.end('404 - Arquivo não encontrado');
            return;
        }

        res.writeHead(200, { 'Content-Type': mimeType });
        res.end(content);
    });
});

// Lidar com encerramento do processo usando Ctrl+C
process.on('SIGINT', () => {
    console.log('\n\n👋 Servidor encerrado');
    process.exit(0);
});
