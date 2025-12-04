async function api(url, data = null) {
  let opt = { method: "POST" };
  if (data) {
    opt.body = new FormData();
    for (let k in data) opt.body.append(k, data[k]);
  }

  let res = await fetch(url, opt);
  return res.text();
}
document.addEventListener("DOMContentLoaded", () => {
  if (document.getElementById("banModal")) return; 

  document.body.insertAdjacentHTML(
    "beforeend",
    `
        <div id="banModal" class="modal">
    <div class="modal-content">
        <h3 id="modalTitle">Заблокировать пользователя</h3>
        
        <label>Причина блокировки:</label>
        <textarea id="banReason" rows="5"></textarea>

        <label class="checkbox-label">
            <input type="checkbox" id="tempBan"> Временная блокировка
        </label>
        <input type="datetime-local" id="banUntil" class="ban-until-input">

        <div class="modal-actions">
            <button onclick="closeBanModal()" class="cancel-btn">Отмена</button>
            <button onclick="submitBan()" class="save-btn">Сохранить</button>
        </div>
    </div>
</div>
    `
  );
});

let currentUserId = null;

function openBanModal(id, reason = "", until = "") {
  currentUserId = id;

  document.getElementById("modalTitle").textContent = reason
    ? "Редактировать бан"
    : "Заблокировать пользователя";
  document.getElementById("banReason").value = reason || "";

  const tempCheck = document.getElementById("tempBan");
  const untilInput = document.getElementById("banUntil");

  if (until && until !== "0000-00-00 00:00:00" && until !== null) {
    tempCheck.checked = true;
    untilInput.style.display = "block";
    untilInput.value = until.replace(" ", "T").substring(0, 16);
  } else {
    tempCheck.checked = false;
    untilInput.style.display = "none";
    untilInput.value = "";
  }

  document.getElementById("banModal").style.display = "block";
}

function closeBanModal() {
  document.getElementById("banModal").style.display = "none";
  currentUserId = null;
}

document.addEventListener("change", (e) => {
  if (e.target.id === "tempBan") {
    document.getElementById("banUntil").style.display = e.target.checked
      ? "block"
      : "none";
  }
});

async function submitBan() {
  const reason = document.getElementById("banReason").value.trim();
  if (!reason) {
    alert("Укажите причину блокировки!");
    return;
  }

  const until = document.getElementById("tempBan").checked
    ? document.getElementById("banUntil").value
    : null;

  if (until && new Date(until) < new Date()) {
    alert("Дата окончания не может быть в прошлом!");
    return;
  }

  const res = await api("api/users.php?action=ban", {
    id: currentUserId,
    reason: reason,
    until: until || "", 
  });

  if (res=="ok") {
    location.reload();
  } else {
    alert("Ошибка: " + (res.error || "неизвестная ошибка"));
  }
}

async function unbanUser(id) {
  if (!confirm("Разблокировать пользователя?")) return;

  const res = await api("api/users.php?action=unban", { id });
  if (res=="ok") {
    location.reload();
  } else {
    alert("Ошибка при разблокировке");
  }
}
