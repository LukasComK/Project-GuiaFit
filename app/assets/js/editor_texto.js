/**
 * EDITOR DE TEXTO RICO PARA RECEITAS
 * Barra de formatação: negrito, itálico, sublinhado, marcadores, listas
 * Salva HTML no textarea escondido
 */
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.rf-editor').forEach(function(editorContainer) {
        const editorId = editorContainer.dataset.editorId;
        const textarea = document.getElementById(editorId);
        const toolbar = editorContainer.querySelector('.rf-toolbar');
        const editorBody = editorContainer.querySelector('.rf-editor-body');

        // Define o HTML inicial a partir do valor do textarea (converte \n para <br>)
        if (textarea && textarea.value.trim()) {
            const valor = textarea.value;
            if (valor.includes('<')) {
                editorBody.innerHTML = valor;
            } else {
                editorBody.innerHTML = valor.replace(/\n/g, '<br>');
            }
        }

        // Função para executar comando de formatação
        function executarComando(cmd) {
            editorBody.focus();
            document.execCommand(cmd, false, null);
            atualizarTextarea();
        }

        // Atualiza o textarea escondido com o HTML do editor
        function atualizarTextarea() {
            textarea.value = editorBody.innerHTML;
        }

        // Botões da barra de ferramentas
        toolbar.querySelectorAll('[data-cmd]').forEach(function(btn) {
            btn.addEventListener('mousedown', function(e) {
                e.preventDefault(); // evita perder a seleção
            });
            btn.addEventListener('click', function() {
                const cmd = this.dataset.cmd;
                if (cmd === 'bullet') {
                    document.execCommand('insertUnorderedList');
                } else if (cmd === 'number') {
                    document.execCommand('insertOrderedList');
                } else if (cmd === 'ingredient') {
                    // Insere marcador "•" no início da linha
                    insertIngredientBullet();
                } else {
                    executarComando(cmd);
                }
                atualizarTextarea();
            });
        });

        function insertIngredientBullet() {
            editorBody.focus();
            document.execCommand('insertText', false, '• ');

            // Cria uma quebra e outro bullet no Enter (manipulação do keydown)
            editorBody.addEventListener('keydown', function(e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    // Pega a linha atual
                    document.execCommand('insertHTML', false, '<br>• ');
                    atualizarTextarea();
                }
            });
        }

        // Detecta a tecla Enter para adicionar "•" automaticamente se o modo marcador estiver ativo
        let marcadorAtivo = false;
        toolbar.querySelector('[data-cmd="ingredient"]').addEventListener('click', function() {
            marcadorAtivo = !marcadorAtivo;
            this.classList.toggle('rf-tool-active', marcadorAtivo);
        });

        // Enter com marcador ativo adiciona "•" na nova linha
        editorBody.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && marcadorAtivo) {
                e.preventDefault();
                document.execCommand('insertHTML', false, '<br>• ');
                atualizarTextarea();
            }
        });

        // Atualização contínua
        editorBody.addEventListener('input', atualizarTextarea);
        editorBody.addEventListener('blur', atualizarTextarea);

        // Inicializa
        atualizarTextarea();
    });
});