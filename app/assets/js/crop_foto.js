/**
 * SISTEMA DE RECORTE DE FOTO DE PERFIL
 * Usa Cropper.js (CDN) para permitir que o usuário ajuste/corte a foto
 * antes de enviar.
 * 
 * Uso: na página com input[type=file], chame:
 *   cropFotoInput(document.getElementById('meuInput'), 'meuForm', 'arquivoFieldName')
 * 
 * Ao selecionar a imagem, abre modal com Cropper.
 * Ao confirmar, gera arquivo cortado e substitui no input.
 */

let cropperAtivo = null;
let cropperArquivoAtual = null;
let cropperCarregando = false;

/**
 * Carrega o Cropper.js (JS + CSS).
 * Prioriza o arquivo LOCAL do projeto (app/assets/vendor/cropperjs/) e só
 * usa o CDN como último recurso. Depender do CDN era um risco: se ele estiver
 * lento/bloqueado no navegador, o modal de recorte nunca abria.
 */
function carregarCropperCDN(sucesso, falha) {
    // Cropper já disponível (local ou CDN carregado antes)
    if (window.Cropper) {
        sucesso();
        return;
    }
    // Já está carregando: aguarda ficar disponível
    if (cropperCarregando) {
        const timer = setInterval(function () {
            if (window.Cropper) {
                clearInterval(timer);
                sucesso();
            }
        }, 100);
        setTimeout(function () {
            if (!window.Cropper) {
                clearInterval(timer);
                cropperCarregando = false;
                if (falha) falha();
            }
        }, 12000);
        return;
    }
    cropperCarregando = true;

    // BASE do projeto (injetada pelas páginas via window.CROPPER_BASE_URL)
    var base = (typeof window.CROPPER_BASE_URL !== 'undefined' && window.CROPPER_BASE_URL)
        ? window.CROPPER_BASE_URL : '';

    // Lista de fontes: primeiro o arquivo LOCAL, depois o CDN
    var fontes = [
        base + '/app/assets/vendor/cropperjs/cropper.min.js',
        'https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.2/cropper.min.js'
    ];
    var fonteAtual = 0;

    // Carrega CSS (local primeiro) — apenas decorativo
    var cssEl = document.createElement('link');
    cssEl.rel = 'stylesheet';
    cssEl.href = base + '/app/assets/vendor/cropperjs/cropper.min.css';
    document.head.appendChild(cssEl);

    function tentarProxima() {
        if (window.Cropper) {
            cropperCarregando = false;
            sucesso();
            return;
        }
        if (fonteAtual >= fontes.length) {
            cropperCarregando = false;
            if (falha) falha();
            return;
        }
        var script = document.createElement('script');
        script.src = fontes[fonteAtual++];
        script.onload = function () {
            if (window.Cropper) {
                cropperCarregando = false;
                sucesso();
            } else {
                tentarProxima();
            }
        };
        script.onerror = tentarProxima;
        document.head.appendChild(script);
    }

    tentarProxima();
}

function cropFotoInput(input, callbackPreview) {
    const file = input.files && input.files[0];
    if (!file) return;

    // 1) Mostra o preview IMEDIATO da imagem original (feedback instantâneo).
    //    Antes disso, o preview só aparecia DEPOIS do recorte — se o CDN
    //    estivesse lento/bloqueado, o usuário não via nada.
    if (callbackPreview) {
        const urlOriginal = URL.createObjectURL(file);
        callbackPreview(urlOriginal);
    }

    // Validação do tamanho (25MB)
    if (file.size > 25 * 1024 * 1024) {
        alert('A imagem excede o tamanho máximo de 25MB.');
        input.value = '';
        return;
    }

    // Validação do tipo
    const tiposPermitidos = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!tiposPermitidos.includes(file.type)) {
        alert('Formato de imagem não suportado. Use JPG, PNG, GIF ou WEBP.');
        input.value = '';
        return;
    }

    // 2) Tenta abrir o recorte. Se o CDN falhar, mantém a foto original
    //    (ela será enviada normalmente, apenas sem recorte).
    carregarCropperCDN(function () {
        abrirModalCrop(file, function (blobRecortado) {
            // Cria um novo FileList com o arquivo recortado
            const nomeOriginal = file.name.split('.')[0] || 'foto';
            const arquivoRecortado = new File([blobRecortado], nomeOriginal + '.jpg', {
                type: 'image/jpeg',
                lastModified: Date.now()
            });

            // Substitui o arquivo no input
            const dataTransfer = new DataTransfer();
            dataTransfer.items.add(arquivoRecortado);
            input.files = dataTransfer.files;

            // Atualiza o preview com a imagem recortada
            if (callbackPreview) {
                const urlPreview = URL.createObjectURL(blobRecortado);
                callbackPreview(urlPreview);
            }
            // IMPORTANTE: NÃO dispara 'change' aqui. Disparar recriava um loop:
            // o handler do input reabria o modal de recorte infinitamente.
        });
    }, function () {
        // CDN indisponível — segue com a foto original selecionada (sem recorte)
    });
}

function abrirModalCrop(file, aoConfirmar) {
    const reader = new FileReader();
    reader.onload = function(e) {
        // Cria a estrutura do modal dinamicamente
        const modal = document.createElement('div');
        modal.className = 'crop-modal-overlay';
        modal.style.cssText = `
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.75); z-index: 10000;
            display: flex; align-items: center; justify-content: center;
        `;

        const modalContent = document.createElement('div');
        modalContent.style.cssText = `
            background: white; border-radius: 12px; padding: 20px;
            max-width: 520px; width: 92%; text-align: center;
            box-shadow: 0 10px 40px rgba(0,0,0,0.3);
        `;
        modalContent.innerHTML = `
            <h3 style="margin-bottom: 10px; color:#333;">Ajuste sua foto de perfil</h3>
            <p style="color:#888; font-size:0.85em; margin-bottom:15px;">Arraste para posicionar e redimensione o quadrado</p>
            <div style="position: relative; max-height: 320px; overflow: hidden; border-radius: 8px; background:#f0f0f0;">
                <img id="crop-imagem" src="${reader.result}" style="max-width: 100%; display: block;">
            </div>
            <div style="display:flex; gap:10px; justify-content:center; margin-top:15px;">
                <button id="crop-cancelar" style="padding:10px 20px; border:none; border-radius:5px; background:#f1f1f1; color:#333; cursor:pointer; font-weight:bold;">Cancelar</button>
                <button id="crop-aplicar" style="padding:10px 20px; border:none; border-radius:5px; background:#4a7c41; color:white; cursor:pointer; font-weight:bold;">✔ Aplicar Recorte</button>
            </div>
        `;

        modal.appendChild(modalContent);
        document.body.appendChild(modal);

        // Inicializa o Cropper
        const img = document.getElementById('crop-imagem');
        const cropper2 = new Cropper(img, {
            aspectRatio: 1,          // Quadrado (ideal para foto circular)
            viewMode: 1,
            dragMode: 'move',
            autoCropArea: 0.8,
            cropBoxMovable: true,
            cropBoxResizable: true,
            toggleDragModeOnDblclick: false,
            background: false,
        });

        // Botões
        document.getElementById('crop-cancelar').addEventListener('click', () => {
            cropper2.destroy();
            modal.remove();
        });

        document.getElementById('crop-aplicar').addEventListener('click', () => {
            const canvas = cropper2.getCroppedCanvas({
                width: 512,
                height: 512,
                imageSmoothingEnabled: true,
                imageSmoothingQuality: 'high'
            });

            if (!canvas) {
                alert('Não foi possível processar o recorte.');
                return;
            }

            canvas.toBlob(function(blob) {
                if (blob) {
                    aoConfirmar(blob);
                }
                cropper2.destroy();
                modal.remove();
            }, 'image/jpeg', 0.92);
        });

        // Fecha com ESC
        document.addEventListener('keydown', function fechar(e) {
            if (e.key === 'Escape' && document.body.contains(modal)) {
                cropper2.destroy();
                modal.remove();
                document.removeEventListener('keydown', fechar);
            }
        });
    };
    reader.readAsDataURL(file);
}