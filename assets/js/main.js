// Funciones de lectura de Zero Glitch
(function () {
    const guardar = (k, v) => { try { localStorage.setItem(k, v); } catch (e) {} };
    const leer = (k) => { try { return localStorage.getItem(k); } catch (e) { return null; } };
    const crear = (tag, clase, texto) => {
        const e = document.createElement(tag);
        if (clase) e.className = clase;
        if (texto) e.textContent = texto;
        return e;
    };

    document.getElementById("temaBtn")?.addEventListener("click", () => {
        const claro = document.documentElement.dataset.theme !== "light";
        document.documentElement.dataset.theme = claro ? "light" : "dark";
        guardar("zg-tema", claro ? "light" : "dark");
    });

    const guia = document.querySelector(".guide-content");
    if (!guia) return;

    const id = new URLSearchParams(location.search).get("id");
    const barra = crear("div", "read-progress");
    const arriba = crear("button", "back-top", "↑");
    arriba.type = "button";
    arriba.setAttribute("aria-label", "Volver arriba");
    arriba.addEventListener("click", () => scrollTo({ top: 0, behavior: "smooth" }));
    document.body.append(barra, arriba);
    addEventListener("scroll", () => {
        const max = document.documentElement.scrollHeight - innerHeight;
        barra.style.width = (max > 0 ? scrollY / max * 100 : 0) + "%";
        arriba.classList.toggle("show", scrollY > 600);
    }, { passive: true });

    const herramientas = crear("div", "reader-tools");
    const boton = (texto, accion) => {
        const b = crear("button", "btn secondary-btn", texto);
        b.type = "button";
        b.addEventListener("click", () => accion(b));
        herramientas.append(b);
        return b;
    };

    // Indice
    const titulos = [...guia.querySelectorAll("h2, h3")];
    let indice = null;
    if (titulos.length >= 3) {
        indice = crear("details", "toc");
        indice.append(crear("summary", "", "Índice (" + titulos.length + ")"));
        const lista = crear("ul");
        titulos.forEach((t, i) => {
            t.id = "s" + i;
            const li = crear("li", t.tagName === "H3" ? "sub" : "");
            const a = crear("a", "", t.textContent.trim());
            a.href = "#s" + i;
            li.append(a);
            lista.append(li);
        });
        indice.append(lista);
    }

    // Spoilers: cerrados por defecto
    const spoilers = [...guia.querySelectorAll("details")];
    if (spoilers.length) {
        boton("Mostrar spoilers", (b) => {
            const abrir = spoilers.some((d) => !d.open);
            spoilers.forEach((d) => (d.open = abrir));
            b.textContent = abrir ? "Ocultar spoilers" : "Mostrar spoilers";
        });
    }

    // Checklist: usa los subtitulos o, si no hay, los elementos de lista
    let puntos = [...guia.querySelectorAll("h3")];
    if (!puntos.length) puntos = [...guia.querySelectorAll("li")];
    if (puntos.length) {
        const clave = "zg-check-" + (window.ZG && ZG.usuario ? "c-" : "") + id;
        let hechos;
        try { hechos = new Set(JSON.parse(leer(clave) || "[]")); } catch (e) { hechos = new Set(); }
        const contador = crear("span", "check-count");
        const contar = () => (contador.textContent = hechos.size + " de " + puntos.length + " completados");
        const cuenta = window.ZG && ZG.usuario;
        const enviar = () => {
            if (!cuenta) return;
            const d = new FormData();
            d.append("csrf", ZG.csrf);
            d.append("id", id);
            d.append("hechos", JSON.stringify([...hechos]));
            d.append("total", new Set(puntos.map((p) => p.textContent.trim())).size);
            fetch("progreso.php", { method: "POST", body: d, keepalive: hechos.size < 500 })
                .then((r) => { if (!r.ok) throw new Error(); })
                .catch(() => (contador.textContent = "No se pudo guardar en tu cuenta"));
        };

        puntos.forEach((p) => {
            const nombre = p.textContent.trim();
            const caja = crear("input", "check-box");
            caja.type = "checkbox";
            caja.checked = hechos.has(nombre);
            caja.setAttribute("aria-label", "Completado: " + nombre);
            p.classList.toggle("done", caja.checked);
            caja.addEventListener("change", () => {
                caja.checked ? hechos.add(nombre) : hechos.delete(nombre);
                p.classList.toggle("done", caja.checked);
                guardar(clave, JSON.stringify([...hechos]));
                contar();
                enviar();
            });
            p.prepend(caja);
        });
        // Descarta marcas de puntos que ya no existen
        const actuales = new Set(puntos.map((p) => p.textContent.trim()));
        hechos = new Set([...hechos].filter((n) => actuales.has(n)));
        contar();

        // La cuenta manda sobre lo guardado en el navegador
        if (cuenta) {
            fetch("progreso.php?id=" + encodeURIComponent(id))
                .then((r) => r.json())
                .then((j) => {
                    if (!Array.isArray(j.hechos)) return;
                    hechos = new Set(j.hechos.filter((n) => actuales.has(n)));
                    puntos.forEach((p) => {
                        const caja = p.querySelector(".check-box");
                        caja.checked = hechos.has(p.textContent.trim());
                        p.classList.toggle("done", caja.checked);
                    });
                    guardar(clave, JSON.stringify([...hechos]));
                    contar();
                })
                .catch(() => {});
        }

        boton("Checklist", (b) => {
            const activo = guia.classList.toggle("checking");
            b.textContent = activo ? "Ocultar checklist" : "Checklist";
            guardar("zg-modo-check", activo ? "1" : "");
        });
        if (leer("zg-modo-check")) herramientas.lastChild.click();
        herramientas.append(contador);
    }

    // En pantallas anchas: indice y herramientas al lado del texto
    if (indice || herramientas.children.length) {
        const zona = crear("div", "guide-layout");
        const lado = crear("aside", "guide-side");
        const cuerpo = crear("div", "guide-main");
        guia.before(zona);
        lado.append(herramientas);
        if (indice) lado.append(indice);
        cuerpo.append(guia);
        zona.append(lado, cuerpo);
        if (indice && matchMedia("(min-width: 1100px)").matches) indice.open = true;
    }
})();

// Cierra los menus al tocar fuera
document.addEventListener("click", (e) => {
    document.querySelectorAll(".nav-dropdown[open]").forEach((d) => { if (!d.contains(e.target)) d.open = false; });
});
