/**
 * Welcome to Cloudflare Workers! This is your first worker.
 *
 * - Run "npm run dev" in your terminal to start a development server
 * - Open a browser tab at http://localhost:8787/ to see your worker in action
 * - Run "npm run deploy" to publish your worker
 *
 * Learn more at https://developers.cloudflare.com/workers/
 */

const LIBERADOS_V4 = ["177.128.56.80"];
const LIBERADOS_V6 = ["2804:d8c:a11:"];

export default {
  async fetch(request) {
    // LOJA: obra da loja nova (29/12/2026). O IP do Ricardo ve a loja na origem;
    // todo o resto continua vendo esta pagina. Na abertura (Fase 5) a rota do
    // Worker sai da zona e este arquivo deixa de valer.
    const ip = request.headers.get("cf-connecting-ip") || "";
    if (LIBERADOS_V4.includes(ip) || LIBERADOS_V6.some((p) => ip.toLowerCase().startsWith(p))) {
      return fetch(request);
    }
    return new Response(`
      <!DOCTYPE html>
      <html lang="pt-BR">
      <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Grupo Loja Suplemento</title>
        <style>
          /* Reset e Configurações Globais */
          html {
            box-sizing: border-box;
          }
          *, *:before, *:after {
            box-sizing: inherit;
          }
          body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background: linear-gradient(135deg, #f0f4f8, #d9e6f6);
            color: #333;
            display: flex;
            justify-content: center;
            align-items: flex-start; /* Alinha no topo em telas maiores */
            padding: 40px 20px;
            margin: 0;
            min-height: 100vh;
          }
          .container {
            max-width: 500px;
            width: 100%;
            background: #fff;
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            text-align: center;
          }
          h1 {
            margin-top: 0;
            margin-bottom: 5px;
            font-size: 2rem;
          }
          h2 {
            margin-top: 0;
            margin-bottom: 30px;
            font-weight: normal;
            color: #666;
            font-size: 1.2rem;
          }
          .btn {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            text-decoration: none;
            font-size: 1.1rem;
            font-weight: bold;
            margin: 18px 0;
            padding: 18px;
            border-radius: 14px;
            color: #fff;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
          }
          .btn img {
            height: 80px;
            width: 100px;
            object-fit: contain;
          }
          .btn:hover {
            transform: translateY(-3px) scale(1.03);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
          }
          .amazon { background: #f66500; }
          .fit { background: #00aeef; }
          .atacado { background: #000000; }
          .small-link {
            font-size: 14px;
            margin-top: -10px;
            margin-bottom: 16px;
          }
          .small-link a {
            color: #555;
            text-decoration: none;
          }
          .small-link a:hover {
            text-decoration: underline;
          }

          /* Estilos para telas menores (celulares) */
          @media (max-width: 600px) {
            body {
              padding: 20px 15px;
              align-items: center; /* Centraliza o container verticalmente */
            }
            .container {
              padding: 25px 20px;
            }
            h1 {
              font-size: 1.8rem;
            }
            h2 {
              font-size: 1.1rem;
            }
            .btn {
              font-size: 1rem;
              padding: 15px;
              flex-direction: column; /* Empilha imagem e texto */
              gap: 8px;
            }
            .btn img {
              height: 60px; /* Ajusta a altura da imagem para o layout empilhado */
            }
          }
        </style>
      </head>
      <body>
        <div class="container">
          <h1>Grupo Loja Suplemento</h1>
          <h2>Onde comprar:</h2>

          <!-- Amazon -->
          <a href="https://www.amazon.com.br/s?me=A9O98T28IVSP2&marketplaceID=A2Q3Y263D00KWC" target="_blank" class="btn amazon">
            <img src="https://meumundofit.com.br/wp-content/uploads/logo-amazon.png" alt="Amazon">
            <span>Vendedor oficial Amazon</span>
          </a>
          <div class="small-link">
            <a href="https://www.amazon.com.br/s?me=A9O98T28IVSP2&marketplaceID=A2Q3Y263D00KWC" target="_blank">
              Veja nossos produtos clicando acima
            </a>
          </div>

          <!-- Atacado Suplemento -->
          <a href="https://www.atacadosuplemento.com.br" target="_blank" class="btn atacado">
            <img src="https://atacadosuplemento.com.br/wp-content/uploads/logo-atacadosuplemento.png" alt="Atacado Suplemento">
            <span>Atacado Suplemento</span>
          </a>
          <div class="small-link">
            <a href="https://www.atacadosuplemento.com.br" target="_blank">www.atacadosuplemento.com.br</a>
          </div>

          <!-- Meu Mundo Fit -->
          <a href="https://www.meumundofit.com.br" target="_blank" class="btn fit">
            <img src="https://meumundofit.com.br/wp-content/uploads/logo-meu-mundo-fit-branco.png" alt="Meu Mundo Fit">
            <span>Meu Mundo Fit</span>
          </a>
          <div class="small-link">
            <a href="https://www.meumundofit.com.br" target="_blank">www.meumundofit.com.br</a>
          </div>

        </div>
      </body>
      </html>
    `, {
      headers: { "content-type": "text/html;charset=UTF-8" },
    });
  }
}
