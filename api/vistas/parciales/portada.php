<?php
/**
 * Portada: título y dibujo de la poción.
 */
?>
<section class="portada" aria-labelledby="titulo-portada">
    <div class="contenedor portada-fila">
        <div class="portada-texto">
            <p class="sobrelinea"><span class="punto" aria-hidden="true"></span>Puntos de venta</p>
            <h1 id="titulo-portada">Tu próxima <span class="rosa">poción</span> está cerca.</h1>
            <p class="bajada">Encuentra dónde comprar La Poción, filtra por ciudad y abre la ruta en tu mapa.</p>
        </div>

        <div class="portada-dibujo" aria-hidden="true">
            <svg class="pocion" viewBox="0 0 260 300" focusable="false">
                <defs>
                    <linearGradient id="liquido" x1="0" y1="0" x2="1" y2="1">
                        <stop offset="0" stop-color="#E50076"/>
                        <stop offset="1" stop-color="#5C0F8B"/>
                    </linearGradient>
                    <clipPath id="frasco-recorte">
                        <path d="M112 62 L112 98 C112 110 96 116 86 130 C64 160 66 216 130 216 C194 216 196 160 174 130 C164 116 148 110 148 98 L148 62 Z"/>
                    </clipPath>
                </defs>

                <circle cx="130" cy="155" r="112" fill="none" stroke="#1DCAD3" stroke-width="1.5" stroke-dasharray="2 10" stroke-linecap="round" opacity=".8"/>

                <ellipse cx="130" cy="230" rx="68" ry="9" fill="#54565A" opacity=".08"/>

                <path d="M112 62 L112 98 C112 110 96 116 86 130 C64 160 66 216 130 216 C194 216 196 160 174 130 C164 116 148 110 148 98 L148 62 Z" fill="#fff" stroke="#54565A" stroke-width="3" stroke-linejoin="round"/>

                <g clip-path="url(#frasco-recorte)">
                    <path d="M50 176 C76 160 100 188 128 176 C156 164 178 186 210 172 L210 240 L50 240 Z" fill="url(#liquido)"/>
                    <path d="M50 176 C76 160 100 188 128 176 C156 164 178 186 210 172" fill="none" stroke="#fff" stroke-width="2" opacity=".4"/>
                    <circle cx="104" cy="204" r="9" fill="#1DCAD3" opacity=".9"/>
                    <circle cx="152" cy="224" r="6" fill="#1DCAD3" opacity=".75"/>
                    <circle cx="128" cy="242" r="4" fill="#fff" opacity=".55"/>
                    <circle cx="168" cy="196" r="4" fill="#fff" opacity=".5"/>
                    <circle cx="88" cy="232" r="3" fill="#fff" opacity=".5"/>
                </g>

                <path d="M92 150 C82 168 82 194 92 212" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" opacity=".9"/>
                <path d="M176 160 C184 178 184 198 178 214" fill="none" stroke="#54565A" stroke-width="2" stroke-linecap="round" opacity=".25"/>

                <path d="M112 62 L112 98 C112 110 96 116 86 130 C64 160 66 216 130 216 C194 216 196 160 174 130 C164 116 148 110 148 98 L148 62" fill="none" stroke="#54565A" stroke-width="3" stroke-linejoin="round"/>

                <rect x="103" y="34" width="54" height="30" rx="8" fill="#5C0F8B"/>
                <line x1="114" y1="45" x2="146" y2="45" stroke="#E50076" stroke-width="3" stroke-linecap="round"/>

                <g fill="#1DCAD3">
                    <path d="M214 92 l3 7 7 3 -7 3 -3 7 -3 -7 -7 -3 7 -3z"/>
                    <path d="M44 116 l2 5 5 2 -5 2 -2 5 -2 -5 -5 -2 5 -2z" opacity=".8"/>
                </g>
                <circle cx="222" cy="150" r="5" fill="#E50076" opacity=".85"/>
            </svg>
        </div>
    </div>
</section>
