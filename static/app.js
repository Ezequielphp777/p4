/* Interacciones de la interfaz */
(function () {
  "use strict";

  function formatNumber(value) {
    var number = Number(value);
    if (!isFinite(number)) return "—";
    return number.toLocaleString("es-AR", { maximumFractionDigits: 3 });
  }

  document.addEventListener("DOMContentLoaded", function () {
    // Avisos: cierre manual y automático
    document.querySelectorAll(".flash").forEach(function (flash) {
      var close = flash.querySelector(".flash-close");
      var hide = function () {
        flash.classList.add("hide");
        window.setTimeout(function () {
          flash.remove();
        }, 350);
      };
      if (close) close.addEventListener("click", hide);
      window.setTimeout(hide, 6000);
    });

    // Confirmación para acciones destructivas
    document.querySelectorAll("form[data-confirm]").forEach(function (form) {
      form.addEventListener("submit", function (event) {
        if (!window.confirm(form.getAttribute("data-confirm"))) {
          event.preventDefault();
        }
      });
    });

    // Botones de impresión
    document.querySelectorAll("[data-print]").forEach(function (button) {
      button.addEventListener("click", function () {
        window.print();
      });
    });

    // Formulario de movimientos
    var form = document.getElementById("movement-form");
    if (!form) return;

    var productSelect = document.getElementById("product_id");
    var stockPreview = document.getElementById("stock-preview");
    var stockUnit = document.getElementById("stock-unit");
    var stockProduct = document.getElementById("stock-product");
    var qtyLabel = document.getElementById("qty-label");
    var qtyInput = document.getElementById("quantity");
    var kindHint = document.getElementById("kind-hint");
    var costField = document.getElementById("cost-field");
    var qtyField = qtyInput.closest(".field");
    var radios = form.querySelectorAll('input[name="kind"]');

    function currentKind() {
      var checked = form.querySelector('input[name="kind"]:checked');
      return checked ? checked.value : "entrada";
    }

    function currentStock() {
      var option = productSelect.options[productSelect.selectedIndex];
      return option && option.value ? Number(option.dataset.stock || 0) : null;
    }

    function updateProduct() {
      var option = productSelect.options[productSelect.selectedIndex];
      if (!option || !option.value) {
        stockPreview.textContent = "—";
        stockUnit.textContent = "";
        stockProduct.textContent = "Seleccioná un producto";
        if (currentKind() === "ajuste") qtyInput.placeholder = "0";
        return;
      }
      stockPreview.textContent = formatNumber(option.dataset.stock || 0);
      stockUnit.textContent = option.dataset.unit || "";
      stockProduct.textContent = (option.textContent || "").split(" · ")[0];
      if (currentKind() === "ajuste") {
        qtyInput.placeholder = formatNumber(option.dataset.stock || 0);
      }
    }

    function updateKind() {
      var kind = currentKind();
      if (kind === "entrada") {
        qtyLabel.innerHTML = 'Cantidad <span class="req">*</span>';
        qtyInput.min = "0";
        qtyInput.placeholder = "0";
        kindHint.textContent = "Suma unidades al stock actual.";
        costField.style.display = "";
        qtyField.style.gridColumn = "";
      } else if (kind === "salida") {
        qtyLabel.innerHTML = 'Cantidad <span class="req">*</span>';
        qtyInput.min = "0";
        qtyInput.placeholder = "0";
        kindHint.textContent = "Resta unidades del stock actual; no puede superar lo disponible.";
        costField.style.display = "none";
        qtyField.style.gridColumn = "span 2";
      } else {
        qtyLabel.innerHTML = 'Nueva cantidad en stock <span class="req">*</span>';
        qtyInput.min = "0";
        var stock = currentStock();
        qtyInput.placeholder = stock === null ? "0" : formatNumber(stock);
        kindHint.textContent = "Fija el stock al valor real contado. Se registra la diferencia.";
        costField.style.display = "none";
        qtyField.style.gridColumn = "span 2";
      }
    }

    productSelect.addEventListener("change", updateProduct);
    radios.forEach(function (radio) {
      radio.addEventListener("change", updateKind);
    });

    updateProduct();
    updateKind();
  });
})();
