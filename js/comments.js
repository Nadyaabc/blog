class CommentsManager {
  constructor(postId, card) {
    this.postId = postId;
    this.card = card;
    this.commentsList = card.querySelector(".comments-list");
    this.commentInput = card.querySelector(".comment-input");
    this.sendBtn = card.querySelector(".comment-send");
    this.commentCountElem = card.querySelector(".comment-count");
    this.commentsBlock = card.querySelector(".comments");
    this.commentBtn = card.querySelector(".comment-btn");
    this.MAX_DEPTH = 5;
    card.commentsManager = this;
    this.init();
  }

  init() {
    this.commentBtn.addEventListener("click", () => {
      this.commentsBlock.classList.toggle("active");
      if (this.commentsBlock.classList.contains("active")) {
        this.loadComments();
      }
    });

    this.sendBtn.addEventListener("click", () => this.addComment());
    this.commentInput.addEventListener("keypress", (e) => {
      if (e.key === "Enter" && !e.shiftKey) {
        e.preventDefault();
        this.sendBtn.click();
      }
    });

    this.commentsList.addEventListener("click", (e) => {
      const replyBtn = e.target.closest(".reply-btn");
      const deleteBtn = e.target.closest(".delete-comment-btn");
      const editBtn = e.target.closest(".edit-comment-btn");
      const reportBtn = e.target.closest(".report-comment-btn"); 
     
      const hideBtn = e.target.closest(".hide-comment-btn");
      const restoreBtn = e.target.closest(".restore-comment-btn");

      if (hideBtn) this.hideComment(hideBtn);
      else if (restoreBtn) this.restoreComment(restoreBtn);
      else if (replyBtn) this.showReplyForm(replyBtn);
      else if (deleteBtn) this.deleteComment(deleteBtn);
      else if (editBtn) this.startEdit(editBtn);
      else if (reportBtn) this.reportComment(reportBtn);
    });
  }

  loadComments() {
    fetch(`comments/load_comments.php?post_id=${this.postId}`)
      .then((r) => r.json())
      .then((data) => {
        if (!data.success) return;

        this.commentsList.innerHTML = "";
        const commentMap = {};
        const roots = [];

        data.comments.forEach((c) => {
          c.formatted_date = new Date(c.created_at).toLocaleString("ru-RU", {
            day: "2-digit",
            month: "2-digit",
            year: "numeric",
            hour: "2-digit",
            minute: "2-digit",
          });
          commentMap[c.id] = { ...c, children: [] };
        });

        data.comments.forEach((c) => {
          if (c.parent_id && commentMap[c.parent_id]) {
            commentMap[c.parent_id].children.push(commentMap[c.id]);
          } else if (!c.parent_id) {
            roots.push(commentMap[c.id]);
          }
        });

        roots.forEach((root) => {
          const wrapper = this.renderTree(root, 0);
          this.commentsList.append(...wrapper.childNodes);
        });

        this.updateCommentCount();
        document.dispatchEvent(new Event('commentsLoaded'));
      })
      .catch((err) => console.error("loadComments error:", err));
  }

  renderTree(comment, depth) {
    const indent = depth * 30;
    const canReply = depth < this.MAX_DEPTH;
    const isAdmin = window.isAdmin === true;
    if (comment.hidden == 1) {
      const adminControls = isAdmin
        ? `
      <div style="margin-top:8px; text-align:right;">
        <button class="restore-comment-btn" data-comment-id="${comment.id}" style="
          background:#27ae60; color:white; border:none; padding:4px 10px; border-radius:6px; font-size:0.8em; cursor:pointer;">
          Восстановить
        </button>
      </div>
    `
        : "";
      const html = `
      <div class="comment-item hidden-comment" style="margin-left:${indent}px; opacity:0.7; margin-bottom:12px; padding:12px; background:#f9f9f9; border-left:4px solid #ccc; border-radius:8px;">
        <i>Комментарий скрыт администратором</i>
        ${
          isAdmin
            ? '<br><small style="color:#856404;">(вы видите его, потому что вы — админ)</small>'
            : ""
        }
        ${adminControls}
      </div>
    `;
      const wrapper = document.createElement("div");
      wrapper.innerHTML = html;
      return wrapper;
    }

    const replyBtn =
      comment.is_owner === 0 && canReply
        ? `<button class="reply-btn" data-comment-id="${comment.id}">Ответить</button>`
        : canReply
        ? ""
        : '<span style="color:#999; font-size:0.8em;">(глубина достигнута)</span>';

    const adminHideBtn = isAdmin
      ? `
    <button class="hide-comment-btn" data-comment-id="${comment.id}" title="Скрыть комментарий">
      <img src="/itivp_kursach/assets/hide.png" style="width:16px;height:16px; opacity:0.7;">
    </button>
  `
      : "";

    const html = `
  <div class="comment-item ${
    comment.is_owner ? "owner" : ""
  }" data-comment-id="${
      comment.id
    }" id="comment-${comment.id}" style="margin-left:${indent}px; border-left:${
      depth > 0 ? "2px solid #ddd" : "none"
    }; padding-left:${depth > 0 ? "15px" : "0"}; margin-bottom:12px;">
    <img src="${
      comment.avatar_url || "/itivp_kursach/uploads/avatars/default.png"
    }" class="comment-avatar" alt="">
    <div class="comment-content">
      <div class="comment-header">
      <b><a class="post-username" href="profile.php?id=${comment.author_id} ">
        ${comment.username}
                    </a></b>
        <span class="comment-date">${comment.formatted_date}</span>
       
        ${replyBtn}
        ${adminHideBtn}
${
  comment.is_owner
    ? ""
    : `
  <button class="report-comment-btn" data-comment-id="${comment.id}" title="Пожаловаться на комментарий">
    <img src="/itivp_kursach/assets/flag.png" class="action-icon" style="width:16px;height:16px;">
  </button>
`
}
${
  comment.is_owner
    ? `
  <div class="comment-actions">
    <button class="edit-comment-btn"><img src="/itivp_kursach/assets/edit.png" class="action-icon"></button>
    <button class="delete-comment-btn"><img src="/itivp_kursach/assets/trashbin.png" class="action-icon"></button>
  </div>`
    : ""
}
      </div>
      <p class="comment-text">${comment.content.replace(/\n/g, "<br>")}</p>
      <div class="reply-form" style="display:none;"></div>
    </div>
  </div>
  <div class="replies"></div>
`;

    const wrapper = document.createElement("div");
    wrapper.innerHTML = html;

    const repliesContainer = wrapper.querySelector(".replies");
    comment.children.forEach((child) => {
      const childWrapper = this.renderTree(child, depth + 1);
      repliesContainer.append(...childWrapper.childNodes);
    });

    return wrapper;
  }

  addComment() {
    const text = this.commentInput.value.trim();
    if (!text) return;

    fetch("comments/add_comment.php", {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: `post_id=${this.postId}&text=${encodeURIComponent(text)}`,
    })
      .then((r) => r.json())
      .then((data) => {
        if (data.success) {
          this.commentInput.value = "";
          this.loadComments();
        } else {
          alert("Ошибка: " + (data.error || "неизвестно"));
        }
      });
  }

  showReplyForm(replyBtn) {
    const commentItem = replyBtn.closest(".comment-item");
    const replyForm = commentItem.querySelector(".reply-form");
    const parentId = replyBtn.dataset.commentId;

    if (replyForm.style.display === "block") {
      replyForm.style.display = "none";
      replyForm.innerHTML = "";
      return;
    }

    replyForm.innerHTML = `
      <textarea class="reply-input" placeholder="Ваш ответ..." style="width:95%; min-height:60px; margin-bottom:5px; resize:none;"></textarea>
      <button class="send-reply-btn">Отправить</button>
      <button class="cancel-reply-btn">Отмена</button>
    `;
    replyForm.style.display = "block";

    const textarea = replyForm.querySelector(".reply-input");
    const sendBtn = replyForm.querySelector(".send-reply-btn");
    const cancelBtn = replyForm.querySelector(".cancel-reply-btn");

    textarea.focus();

    const send = () => {
      const text = textarea.value.trim();
      if (!text) return;

      fetch("comments/add_comment.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: `post_id=${this.postId}&text=${encodeURIComponent(
          text
        )}&parent_id=${parentId}`,
      })
        .then((r) => r.json())
        .then((data) => {
          if (data.success) {
            this.loadComments();
            replyForm.style.display = "none";
            replyForm.innerHTML = "";
          } else {
            alert("Ошибка: " + (data.error || "неизвестно"));
          }
        });
    };

    sendBtn.onclick = send;
    textarea.addEventListener("keydown", (e) => {
      if (e.key === "Enter" && !e.shiftKey) {
        e.preventDefault();
        send();
      }
    });
    cancelBtn.onclick = () => {
      replyForm.style.display = "none";
      replyForm.innerHTML = "";
    };
  }

  deleteComment(deleteBtn) {
    const commentItem = deleteBtn.closest(".comment-item");
    if (!commentItem || !confirm("Удалить комментарий?")) return;

    fetch("comments/delete_comment.php", {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: `comment_id=${commentItem.dataset.commentId}`,
    })
      .then((r) => r.json())
      .then((data) => {
        if (data.success) {
          commentItem.remove();
          this.updateCommentCount();
        } else {
          alert("Ошибка: " + (data.error || "неизвестно"));
        }
      });
  }
  startEdit(editBtn) {
    const commentItem = editBtn.closest(".comment-item");
    const commentTextElem = commentItem.querySelector(".comment-text");
    const oldText = commentTextElem.innerText;

    if (commentItem.querySelector(".edit-comment-form")) return;

    commentTextElem.style.display = "none";

    const editForm = document.createElement("div");
    editForm.classList.add("edit-comment-form");
    editForm.innerHTML = `
    <textarea class="comment-input edit-textarea" placeholder="Редактировать комментарий...">${oldText}</textarea>
    <div class="reply-actions">
      <button class="send-reply-btn save-btn">Сохранить</button>
      <button class="cancel-reply-btn cancel-btn">Отмена</button>
    </div>
  `;

    const container = commentTextElem.parentElement;
    container.appendChild(editForm);

    const textarea = editForm.querySelector(".edit-textarea");
    const saveBtn = editForm.querySelector(".save-btn");
    const cancelBtn = editForm.querySelector(".cancel-btn");

    textarea.focus();

    saveBtn.onclick = () => {
      const newText = textarea.value.trim();
      if (!newText) return;

      fetch("comments/edit_comment.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: `comment_id=${
          commentItem.dataset.commentId
        }&text=${encodeURIComponent(newText)}`,
      })
        .then((r) => r.json())
        .then((data) => {
          if (data.success) {
            commentTextElem.innerHTML = newText.replace(/\n/g, "<br>");
            commentTextElem.style.display = "block";
            editForm.remove();
          } else {
            alert("Ошибка: " + (data.error || "неизвестно"));
          }
        });
    };

    cancelBtn.onclick = () => {
      commentTextElem.style.display = "block";
      editForm.remove();
    };
  }
  reportComment(reportBtn) {
    const commentId = reportBtn.dataset.commentId;
    const commentItem = reportBtn.closest(".comment-item");

    if (reportBtn.disabled) {
      alert("Вы уже отправили жалобу на этот комментарий");
      return;
    }

    const reason = prompt("Укажите причину жалобы на комментарий:", "");
    if (!reason || reason.trim().length < 5) {
      alert("Причина должна быть не короче 5 символов");
      return;
    }

    fetch("comments/report_comment.php", {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: `comment_id=${commentId}&reason=${encodeURIComponent(
        reason.trim()
      )}`,
    })
      .then((r) => r.json())
      .then((data) => {
        if (data.success) {
          alert("Жалоба отправлена. Спасибо!");
          reportBtn.disabled = true;
          reportBtn.title = "Жалоба отправлена";
          reportBtn.innerHTML =
            '<img src="/itivp_kursach/assets/flag-filled.png" class="action-icon" style="width:16px;height:16px;">';
        } else {
          alert("Ошибка: " + (data.error || "неизвестно"));
        }
      })
      .catch(() => alert("Ошибка сети"));
  }
hideComment(btn) {
  const commentId = btn.dataset.commentId;
  if (!confirm("Скрыть этот комментарий?")) return;

  fetch("comments/hide_comment.php", {
    method: "POST",
    headers: { "Content-Type": "application/x-www-form-urlencoded" },
    body: `comment_id=${commentId}&action=hide`
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      this.loadComments();
    } else {
      alert("Ошибка: " + (data.error || "неизвестно"));
    }
  });
}

restoreComment(btn) {
  const commentId = btn.dataset.commentId;
  if (!confirm("Восстановить комментарий?")) return;

  fetch("comments/hide_comment.php", {
    method: "POST",
    headers: { "Content-Type": "application/x-www-form-urlencoded" },
    body: `comment_id=${commentId}&action=restore`
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      this.loadComments();
    } else {
      alert("Ошибка: " + (data.error || "неизвестно"));
    }
  });
}

  updateCommentCount() {
    const count = this.commentsList.querySelectorAll(".comment-item").length;
    this.commentCountElem.innerHTML = count;
  }
}

document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll(".post-card").forEach((card) => {
    const postId = card.dataset.postId;
    new CommentsManager(postId, card);
  });
});
