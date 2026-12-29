/* Tema da Loja Suplemento: so o botao do menu no celular. */
(function () {
	var botao = document.querySelector('.topo__menu-botao');
	var menu = document.getElementById('menu-principal');
	if (!botao || !menu) {
		return;
	}
	botao.addEventListener('click', function () {
		var aberto = menu.classList.toggle('menu-principal--aberto');
		botao.setAttribute('aria-expanded', aberto ? 'true' : 'false');
	});
})();
