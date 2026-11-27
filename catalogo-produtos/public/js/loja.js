/* La Casa de Doces: interações do catálogo e do checkout (sem dependências) */
(function () {
    'use strict';

    var real = function (valor) {
        return 'R$ ' + valor.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    };

    /* ------------------------------------------------ máscara de telefone */
    window.mascaraTelefone = function (input) {
        var v = input.value.replace(/\D/g, '').slice(0, 11);
        if (v.length > 10) v = v.replace(/^(\d{2})(\d{5})(\d{4}).*/, '($1) $2-$3');
        else if (v.length > 6) v = v.replace(/^(\d{2})(\d{4})(\d{0,4}).*/, '($1) $2-$3');
        else if (v.length > 2) v = v.replace(/^(\d{2})(\d{0,5})/, '($1) $2');
        else if (v.length > 0) v = v.replace(/^(\d*)/, '($1');
        input.value = v;
    };

    /* --------------------------------------------- seletor de quantidade */
    document.querySelectorAll('[data-seletor-qtd]').forEach(function (seletor) {
        var input = seletor.querySelector('input');
        var mudar = function (delta) {
            var atual = parseInt(input.value, 10) || 1;
            var max = parseInt(input.max, 10) || 100;
            input.value = Math.min(max, Math.max(1, atual + delta));
            input.dispatchEvent(new Event('input', { bubbles: true }));
        };
        seletor.querySelector('[data-menos]').addEventListener('click', function () { mudar(-1); });
        seletor.querySelector('[data-mais]').addEventListener('click', function () { mudar(1); });
    });

    /* -------------------- carrinho: salva a quantidade sozinho ao mudar */
    document.querySelectorAll('form[data-auto-envio]').forEach(function (form) {
        var espera;
        var botao = form.querySelector('button[type="submit"]');
        if (botao) botao.classList.add('visualmente-oculto');
        form.addEventListener('input', function () {
            clearTimeout(espera);
            espera = setTimeout(function () { form.submit(); }, 600);
        });
    });

    /* ----------------------------------------- opções do produto e total */
    document.querySelectorAll('form[data-form-produto]').forEach(function (form) {
        var precoBase = parseFloat(form.dataset.preco) || 0;
        var grupos = Array.prototype.slice.call(form.querySelectorAll('[data-opcao]'));
        var qtdInput = form.querySelector('input[name="quantidade"]');
        var botoes = document.querySelectorAll('[data-botao-produto="' + form.id + '"]');
        var avisos = document.querySelectorAll('[data-aviso-falta="' + form.id + '"]');
        var totais = document.querySelectorAll('[data-total="' + form.id + '"]');

        var analisar = function () {
            var adicional = 0;
            var faltando = [];

            grupos.forEach(function (grupo) {
                var inputs = Array.prototype.slice.call(grupo.querySelectorAll('input'));
                var marcados = inputs.filter(function (i) { return i.checked; });
                var min = parseInt(grupo.dataset.min, 10) || 0;
                var max = parseInt(grupo.dataset.max, 10) || 0;
                var obrigatorio = grupo.dataset.obrigatorio === '1';
                var nome = grupo.dataset.nome.replace(/\s*\(.*\)\s*$/, '');

                marcados.forEach(function (i) { adicional += parseFloat(i.dataset.precoAdicional) || 0; });

                if (grupo.dataset.opcao === 'multipla') {
                    inputs.forEach(function (i) { i.disabled = !i.checked && max > 0 && marcados.length >= max; });
                    var contador = grupo.querySelector('[data-contador]');
                    if (contador && max) {
                        contador.textContent = marcados.length + ' de ' + max + ' escolhidos';
                        contador.classList.toggle('contador-ok', marcados.length >= (min || max));
                    }
                    if ((obrigatorio || marcados.length > 0) && min && marcados.length < min) {
                        faltando.push((min - marcados.length) + ' em ' + nome.toLowerCase());
                    } else if (obrigatorio && marcados.length === 0) {
                        faltando.push(nome.toLowerCase());
                    }
                } else if (obrigatorio && marcados.length === 0) {
                    faltando.push(nome.toLowerCase());
                }
            });

            var quantidade = Math.max(1, parseInt(qtdInput && qtdInput.value, 10) || 1);
            var total = (precoBase + adicional) * quantidade;
            totais.forEach(function (el) { el.textContent = real(total); });

            var resumo = form.querySelectorAll('[data-resumo-opcao]');
            resumo.forEach(function (el) {
                var grupo = form.querySelector('[data-opcao-id="' + el.dataset.resumoOpcao + '"]');
                var nomes = grupo ? Array.prototype.slice.call(grupo.querySelectorAll('input:checked')).map(function (i) { return i.dataset.valor; }) : [];
                el.textContent = nomes.length ? nomes.join(', ') : '—';
            });

            var texto = faltando.length ? 'Falta escolher: ' + faltando.join(', ') + '.' : '';
            avisos.forEach(function (el) { el.textContent = texto; el.hidden = !texto; });
            botoes.forEach(function (b) { b.setAttribute('aria-disabled', faltando.length ? 'true' : 'false'); });
            return faltando.length === 0;
        };

        form.addEventListener('change', analisar);
        form.addEventListener('input', analisar);

        form.addEventListener('submit', function (e) {
            if (!analisar()) {
                e.preventDefault();
                var primeiro = grupos.find(function (g) {
                    var min = parseInt(g.dataset.min, 10) || 0;
                    var n = g.querySelectorAll('input:checked').length;
                    return (g.dataset.obrigatorio === '1' && n === 0) || (min && n > 0 && n < min) || (g.dataset.obrigatorio === '1' && min && n < min);
                });
                if (primeiro) {
                    primeiro.classList.add('bloco-opcao-erro');
                    primeiro.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        });

        // Botões fora do form (barra fixa no celular) enviam o form
        botoes.forEach(function (b) {
            if (b.form !== form && b.getAttribute('form') !== form.id) {
                b.addEventListener('click', function () { form.requestSubmit ? form.requestSubmit() : form.submit(); });
            }
        });

        grupos.forEach(function (g) { g.addEventListener('change', function () { g.classList.remove('bloco-opcao-erro'); }); });
        analisar();
    });

    /* ------------------------------------------------ checkout: entrega */
    var checkout = document.querySelector('form[data-checkout]');
    if (checkout) {
        var endereco = document.getElementById('endereco');
        var obrigatorios = ['rua', 'numero', 'bairro', 'cep'];
        var taxa = document.querySelectorAll('[data-taxa-entrega]');

        var atualizarEntrega = function () {
            var marcado = checkout.querySelector('input[name="tipo_entrega"]:checked');
            var entrega = marcado && marcado.value === 'entrega';
            endereco.hidden = !entrega;
            obrigatorios.forEach(function (id) {
                var campo = document.getElementById(id);
                if (campo) campo.required = entrega;
            });
            taxa.forEach(function (el) { el.textContent = entrega ? 'A combinar' : 'Grátis (retirada)'; });
        };
        checkout.querySelectorAll('input[name="tipo_entrega"]').forEach(function (r) { r.addEventListener('change', atualizarEntrega); });
        atualizarEntrega();

        /* busca de endereço pelo CEP (ViaCEP) */
        var cep = document.getElementById('cep');
        var statusCep = document.getElementById('status-cep');
        var ultimoCep = '';
        if (cep) {
            cep.addEventListener('input', function () {
                var digitos = cep.value.replace(/\D/g, '').slice(0, 8);
                cep.value = digitos.length > 5 ? digitos.slice(0, 5) + '-' + digitos.slice(5) : digitos;
                if (digitos.length !== 8 || digitos === ultimoCep) return;
                ultimoCep = digitos;
                statusCep.textContent = 'Buscando endereço…';
                fetch('https://viacep.com.br/ws/' + digitos + '/json/')
                    .then(function (r) { return r.json(); })
                    .then(function (dados) {
                        if (dados.erro) { statusCep.textContent = 'CEP não encontrado. Preencha o endereço abaixo.'; return; }
                        var rua = document.getElementById('rua');
                        var bairro = document.getElementById('bairro');
                        if (dados.logradouro && !rua.value) rua.value = dados.logradouro;
                        if (dados.bairro && !bairro.value) bairro.value = dados.bairro;
                        statusCep.textContent = 'Endereço encontrado. Confira e informe o número.';
                        document.getElementById('numero').focus();
                    })
                    .catch(function () { statusCep.textContent = 'Não foi possível buscar o CEP. Preencha o endereço abaixo.'; });
            });
        }

        /* horários: bloqueia os que não respeitam a antecedência mínima */
        var data = document.getElementById('data');
        var horarios = document.querySelector('[data-horarios]');
        if (data && horarios) {
            var antecedencia = parseInt(horarios.dataset.antecedencia, 10) || 0;
            var atualizarHorarios = function () {
                var limite = new Date(Date.now() + antecedencia * 3600 * 1000);
                horarios.querySelectorAll('input').forEach(function (input) {
                    if (!data.value) { input.disabled = false; return; }
                    var quando = new Date(data.value + 'T' + input.value + ':00');
                    input.disabled = quando < limite;
                    if (input.disabled) input.checked = false;
                });
            };
            data.addEventListener('change', atualizarHorarios);
            atualizarHorarios();
        }

        /* nome da foto escolhida */
        var foto = document.getElementById('foto_inspiracao');
        var nomeFoto = document.getElementById('nome-foto');
        if (foto && nomeFoto) {
            foto.addEventListener('change', function () {
                nomeFoto.textContent = foto.files.length ? foto.files[0].name : 'Envie uma imagem do bolo que você imaginou (até 5 MB)';
            });
        }

        /* botão da barra fixa envia o checkout */
        document.querySelectorAll('[data-enviar-checkout]').forEach(function (b) {
            b.addEventListener('click', function () { checkout.requestSubmit ? checkout.requestSubmit() : checkout.submit(); });
        });
    }
})();
