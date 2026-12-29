// Editor visual: convierte cualquier textarea[data-editor] en un editor con botones
(function () {
    const permitidas = ["H2", "H3", "P", "STRONG", "EM", "UL", "OL", "LI", "BLOCKQUOTE", "A", "BR", "IMG", "DETAILS", "SUMMARY", "TABLE", "TR", "TH", "TD"];
    const base = location.pathname.includes("/admin/") ? "../" : "";

    // Copia solo etiquetas y atributos permitidos (DOMParser no ejecuta nada)
    function limpiar(origen, destino, paraEditar) {
        origen.childNodes.forEach((n) => {
            if (n.nodeType === 3) return destino.append(n.textContent);
            if (n.nodeType !== 1 || ["SCRIPT", "STYLE", "IFRAME"].includes(n.tagName)) return;
            let tag = { B: "STRONG", I: "EM", DIV: "P", H1: "H2", H4: "H3", TBODY: "", THEAD: "" }[n.tagName] ?? n.tagName;
            if (!permitidas.includes(tag)) return limpiar(n, destino, paraEditar);
            // Un párrafo no puede contener listas, títulos ni spoilers: se saca su contenido
            if (tag === "P" && n.querySelector("p,div,ul,ol,details,table,h1,h2,h3,h4,blockquote")) return limpiar(n, destino, paraEditar);
            const e = document.createElement(tag);
            if (tag === "A") {
                const h = n.getAttribute("href") || "";
                if (/^https?:\/\//i.test(h)) e.setAttribute("href", h);
            }
            if (tag === "IMG") {
                let src = n.getAttribute("src") || "";
                if (base && src.startsWith(base)) src = src.slice(base.length);
                if (!/^(https?:\/\/|assets\/img\/guias\/)/i.test(src)) return;
                e.setAttribute("src", paraEditar && src.startsWith("assets/") ? base + src : src);
                e.setAttribute("alt", n.getAttribute("alt") || "");
            }
            if (tag === "DETAILS" && paraEditar) e.open = true;
            limpiar(n, e, paraEditar);
            destino.append(e);
        });
    }

    document.querySelectorAll("textarea[data-editor]").forEach((area) => {
        const caja = document.createElement("div");
        caja.className = "editor";
        const barra = document.createElement("div");
        barra.className = "editor-bar";
        const hoja = document.createElement("div");
        hoja.className = "editor-area guide-content";
        hoja.contentEditable = "true";
        hoja.setAttribute("role", "textbox");
        hoja.setAttribute("aria-multiline", "true");
        hoja.setAttribute("aria-label", "Contenido de la guía");

        let inicial = area.value;
        if (!/<[a-z]/i.test(inicial)) inicial = inicial.replace(/\n/g, "<br>");
        limpiar(new DOMParser().parseFromString(inicial, "text/html").body, hoja, true);

        const orden = (c, v) => { hoja.focus(); document.execCommand(c, false, v); };
        const texto = (t) => t.replace(/[&<>]/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;" }[c]));
        const boton = (nombre, accion) => {
            const b = document.createElement("button");
            b.type = "button";
            b.textContent = nombre;
            b.addEventListener("mousedown", (e) => e.preventDefault());
            b.addEventListener("click", accion);
            barra.append(b);
        };

        boton("Título", () => orden("formatBlock", "h2"));
        boton("Subtítulo", () => orden("formatBlock", "h3"));
        boton("Texto", () => orden("formatBlock", "p"));
        boton("Negrita", () => orden("bold"));
        boton("Cursiva", () => orden("italic"));
        boton("• Lista", () => orden("insertUnorderedList"));
        boton("1. Lista", () => orden("insertOrderedList"));
        boton("Enlace", () => {
            const u = prompt("Pega el enlace (https://...)");
            if (u && /^https?:\/\//i.test(u)) orden("createLink", u);
        });
        boton("Spoiler", () => orden("insertHTML", "<details open><summary>Spoiler</summary><p>" +
            (texto(String(getSelection())) || "Escribe aquí lo que quieres ocultar") + "</p></details><p><br></p>"));

        const archivo = document.createElement("input");
        archivo.type = "file";
        archivo.accept = "image/jpeg,image/png,image/gif,image/webp";
        archivo.hidden = true;
        let posicion = null;
        boton("Imagen", () => {
            const s = getSelection();
            posicion = s.rangeCount && hoja.contains(s.anchorNode) ? s.getRangeAt(0).cloneRange() : null;
            archivo.click();
        });
        archivo.addEventListener("change", async () => {
            if (!archivo.files[0]) return;
            const datos = new FormData();
            datos.append("csrf", area.form.querySelector("[name=csrf]").value);
            datos.append("imagen", archivo.files[0]);
            archivo.value = "";
            try {
                const r = await fetch(base + "subir-imagen.php", { method: "POST", body: datos });
                const j = await r.json();
                if (!r.ok) throw new Error(j.error);
                const img = document.createElement("img");
                img.src = base + j.url;
                img.alt = "";
                if (posicion) { posicion.collapse(false); posicion.insertNode(img); } else hoja.append(img);
            } catch (e) {
                alert(e.message || "No se pudo subir la imagen.");
            }
        });

        const sincronizar = () => {
            const limpio = document.createElement("div");
            limpiar(hoja, limpio, false);
            area.value = limpio.textContent.trim() || limpio.querySelector("img") ? limpio.innerHTML : "";
        };

        area.required = false;
        area.hidden = true;
        caja.append(barra, hoja, archivo);
        area.after(caja);
        area.form.addEventListener("submit", (e) => {
            sincronizar();
            if (!area.value) { e.preventDefault(); alert("Escribe el contenido de la guía."); }
        });
    });
})();
