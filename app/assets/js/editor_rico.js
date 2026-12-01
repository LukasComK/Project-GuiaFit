/**
 * EDITOR DE TEXTO RICO (TinyMCE 6) - GuiaFit
 * ---------------------------------------------------------------
 * Substitui o antigo editor baseado em document.execCommand
 * (API obsoleta/removida dos navegadores) por uma biblioteca
 * completa, mantida e instalada localmente em:
 *   app/assets/vendor/tinymce/
 *
 * ESTRATÉGIA À PROVA DE FALHAS:
 *   Os <textarea> NÃO ficam mais escondidos. Eles aparecem como
 *   caixas normais e, quando o TinyMCE termina de inicializar
 *   sobre eles, a própria biblioteca esconde o textarea e mostra
 *   o editor visual. Se o TinyMCE falhar por qualquer motivo,
 *   a caixa de texto original continua visível e utilizável.
 *
 * INICIALIZAÇÃO TARDIA (LAZY):
 *   O formulário usa etapas com display:none. Editores WYSIWYG
 *   criados dentro de containers ocultos ficam invisíveis/tamanho
 *   zerado. Por isso, cada editor só é criado quando seu painel
 *   fica VISÍVEL.
 *
 * Integração:
 *   - O HTML gerado é sincronizado de volta ao textarea a cada
 *     alteração (validação, contadores e backend continuam ok);
 *   - Conteúdo legado em texto puro (quebras \n) vira <br>;
 *   - Interface em português (langs/pt_BR.js).
 */
(function () {
    'use strict';

    var INICIADOS = {};   // ids já inicializados
    var AGENDADOS = {};   // ids com inicialização agendada
    var PARES = [];       // [{ editor, textarea }] ativos

    /** Configuração específica de cada campo */
    var CONFIGS = {
        ingredientes: {
            placeholder: 'Ex:\n\u2022 1/2 x\u00EDcara de aveia em flocos\n\u2022 1 x\u00EDcara de \u00E1gua\n\u2022 Canela a gosto',
            plugins: 'lists advlist autolink link charmap searchreplace wordcount',
            toolbar: 'undo redo | blocks | bold italic underline strikethrough | forecolor backcolor | bullist numlist | alignleft aligncenter alignright | link charmap | removeformat',
            block_formats: 'Par\u00e1grafo=p; T\u00edtulo grande=h2; T\u00edtulo m\u00e9dio=h3',
            min_height: 320
        },
        modo_preparo: {
            placeholder: 'Descreva o passo a passo do preparo...\nDica: use listas numeradas para organizar os passos.',
            plugins: 'lists advlist autolink link charmap searchreplace wordcount',
            toolbar: 'undo redo | blocks | bold italic underline strikethrough | forecolor backcolor | bullist numlist | alignleft aligncenter alignright | link charmap | removeformat',
            block_formats: 'Par\u00e1grafo=p; T\u00edtulo grande=h2; T\u00edtulo m\u00e9dio=h3',
            min_height: 320
        }
    };

    /** Verifica se o HTML não possui conteúdo visível */
    function htmlEstaVazio(html) {
        var div = document.createElement('div');
        div.innerHTML = html || '';
        var texto = (div.textContent || '').replace(/\u00A0/g, ' ').trim();
        var temMidia = div.querySelector('img, ul, ol, table, hr');
        return texto === '' && !temMidia;
    }

    /** Converte conteúdo legado (texto puro com quebras de linha) em HTML */
    function converterLegado(textarea) {
        if (!textarea.value) return;
        textarea.value = textarea.value.replace(/\r\n|\r|\n/g, '<br>');
    }

    /** Sincroniza o HTML do editor de volta ao textarea escondido */
    function sincronizar(par) {
        var html = par.editor.getContent();
        par.textarea.value = htmlEstaVazio(html) ? '' : html;
        // Dispara 'input' para que contadores/validações existentes reajam
        par.textarea.dispatchEvent(new Event('input', { bubbles: true }));
    }

    /** Configuração compartilhada entre os campos */
    function configuracaoBase(extra) {
        return Object.assign({
            language: 'pt_BR',
            menubar: false,
            branding: false,
            promotion: false,
            convert_urls: false,
            relative_urls: false,
            remove_script_host: false,
            link_default_protocol: 'https',
            object_resizing: false,
            browser_spellcheck: true,
            skin: 'oxide',
            content_style:
                'body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;' +
                ' font-size: 14px; color: #333; line-height: 1.6; margin: 10px 12px; }'
        }, extra);
    }

    /** Cria o editor de um campo (somente quando visível e só uma vez) */
    function iniciarEditor(id) {
        if (INICIADOS[id]) return;

        var textarea = document.getElementById(id);
        if (!textarea) return;

        if (typeof window.tinymce === 'undefined') {
            AGENDADOS[id] = false;
            return;
        }

        INICIADOS[id] = true;
        converterLegado(textarea);

        try {
            tinymce.init(configuracaoBase(Object.assign(
                { target: textarea },
                CONFIGS[id],
                {
                    init_instance_callback: function (editor) {
                        var par = { editor: editor, textarea: textarea };
                        PARES.push(par);

                        ['input', 'change', 'SetContent', 'ExecCommand', 'Undo', 'Redo', 'blur']
                            .forEach(function (evt) {
                                editor.on(evt, function () { sincronizar(par); });
                            });

                        sincronizar(par);
                    }
                }
            )));
        } catch (e) {
            // Extreme: falha ao criar -> textarea permanece visível
            INICIADOS[id] = false;
            AGENDADOS[id] = false;
        }
    }

    /** Um campo está visível quando ele e todos os ancestrais estão visíveis */
    function campoVisivel(textarea) {
        var el = textarea;
        while (el && el !== document.body) {
            var estilo = window.getComputedStyle(el);
            if (estilo.display === 'none' || estilo.visibility === 'hidden') {
                return false;
            }
            el = el.parentElement;
        }
        return true;
    }

    function verificarCampos() {
        Object.keys(CONFIGS).forEach(function (id) {
            if (INICIADOS[id] || AGENDADOS[id]) return;

            var textarea = document.getElementById(id);
            if (!textarea) return;

            if (campoVisivel(textarea)) {
                AGENDADOS[id] = true;
                setTimeout(function () { iniciarEditor(id); }, 120);
            }
        });
    }

    function monitorar() {
        verificarCampos();

        var faltaAlgum = Object.keys(CONFIGS).some(function (id) {
            return !INICIADOS[id];
        });

        if (faltaAlgum) setTimeout(monitorar, 300);
    }

    // Garante valores atualizados ANTES de qualquer validação no submit
    document.addEventListener('submit', function () {
        PARES.forEach(sincronizar);
    }, true);

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', monitorar);
    } else {
        monitorar();
    }
})();