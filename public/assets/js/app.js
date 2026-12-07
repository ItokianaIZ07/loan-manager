document.addEventListener("DOMContentLoaded", () => {
  const sidebar = document.querySelector("#sidebar");
  const overlay = document.querySelector(".sidebar-overlay");
  const toggle = document.querySelector("[data-sidebar-toggle]");
  const close = () => {
    sidebar?.classList.remove("open");
    overlay?.classList.remove("open");
  };
  toggle?.addEventListener("click", () => {
    sidebar?.classList.toggle("open");
    overlay?.classList.toggle("open");
  });
  overlay?.addEventListener("click", close);
  document
    .querySelector("[data-sidebar-close]")
    ?.addEventListener("click", close);

  const list = document.querySelector("#equipment-list");
  const addButton = document.querySelector("#add-equipment");
  const template = document.querySelector("#equipment-option-template");
  if (list && addButton && template) {
    let index = list.querySelectorAll(".request-item-row").length;
    const updateRemoveButtons = () => {
      const rows = [...list.querySelectorAll(".request-item-row")];
      rows.forEach((row) => {
        const remove = row.querySelector(".remove-line");
        if (remove) remove.disabled = rows.length === 1;
      });
    };
    addButton.addEventListener("click", () => {
      const row = document.createElement("div");
      row.className = "request-item-row";
      const select = document.createElement("select");
      select.name = `items[${index}][id_equipment]`;
      select.required = true;
      select.innerHTML =
        '<option value="">Choisir un équipement</option>' + template.innerHTML;
      const quantity = document.createElement("input");
      quantity.type = "number";
      quantity.name = `items[${index}][quantity]`;
      quantity.min = "1";
      quantity.value = "1";
      quantity.required = true;
      quantity.setAttribute("aria-label", "Quantité");
      const remove = document.createElement("button");
      remove.type = "button";
      remove.className = "remove-line";
      remove.textContent = "×";
      remove.setAttribute("aria-label", "Supprimer cette ligne");
      remove.addEventListener("click", () => {
        row.remove();
        updateRemoveButtons();
      });
      row.append(select, quantity, remove);
      list.appendChild(row);
      index++;
      updateRemoveButtons();
    });
  }
  const profileMini = document.querySelector(
    '.profile-mini',
  );
  if (!profileMini) return;

  const logoutLink = profileMini.querySelector(".more");
  if (!logoutLink) return;

  logoutLink.addEventListener("click", (event) => {
    const confirmed = window.confirm("Voulez-vous vraiment vous déconnecter ?");
    if (confirmed) {
        const formLogout = document.createElement("form");
        formLogout.method = "POST";
        formLogout.action = "/logout";
        document.body.appendChild(formLogout);
        formLogout.submit();
    }
  });
});
