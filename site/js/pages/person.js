import { ROOT, APP } from "../../../shared/js/config/app.config.js";
import { html } from "../../../shared/js/core/dom.js";
import { notify } from "../../../shared/js/ui/notify.js";
import { pageHero, pageBody, notice } from "../sections/page-sections.js";
let currentProfileTitle = "People of OGA";

export const title = "People of OGA";

async function getProfile(slug) {
  const response = await fetch(
    `${APP.data.apiBase}/people/${encodeURIComponent(slug)}`,
    { headers: { Accept: "application/json" } },
  );

  if (response.status === 404) return null;

  if (!response.ok) {
    throw new Error("Could not load this profile.");
  }

  return response.json();
}

export default async function person(ctx) {
  const slug = decodeURIComponent(
    location.pathname.replace(/\/+$/, "").split("/").pop() || "",
  );

  if (!slug || slug === "people") {
    return notice({
      icon: "fa-user",
      title: "Profile not found",
      text: "The requested profile could not be found.",
      actions: [{ label: "Meet the people of OGA", href: "about" }],
    });
  }

  const profile = await getProfile(slug);

  if (!profile) {
    return notice({
      icon: "fa-user-slash",
      title: "Profile not found",
      text: "This profile does not exist or is not publicly available.",
      actions: [{ label: "Back to About", href: "about" }],
    });
  }

  currentProfileTitle = profile.metaTitle || `${profile.name} | ${profile.title} — OGA Awards`;

  const photo = profile.photo
    ? ROOT + profile.photo
    : ROOT + "assets/images/logo/logo.jpeg";

  const biography = (profile.biography || "")
    .split(/\n\s*\n/)
    .map((paragraph) => paragraph.trim())
    .filter(Boolean);

  const message = (profile.message || "")
    .split(/\n\s*\n/)
    .map((paragraph) => paragraph.trim())
    .filter(Boolean);

  const edition = [profile.editionName, profile.editionLabel, profile.year]
    .filter(Boolean)
    .join(" ");

  return html`
    ${pageHero({
      eyebrow: "People of OGA",
      title: profile.name,
      lead: profile.title,
      crumbs: [
        { label: "About", href: "about" },
        { label: "People of OGA", href: "about" },
        { label: profile.name },
      ],
    })}
    ${pageBody(
      html`
        <article class="oga-public-person">
          <div class="oga-public-person__header">
            <div class="oga-public-person__portrait">
              <img src="${photo}" alt="${profile.name}" />
            </div>

            <div class="oga-public-person__identity">
              <span class="oga-eyebrow">${profile.category}</span>
              <h2>${profile.name}</h2>
              <p class="oga-public-person__title">${profile.title}</p>

              ${edition
                ? html`<p class="oga-public-person__edition">
                    <i class="fa-regular fa-calendar me-2"></i>${edition}
                  </p>`
                : ""}
            </div>
          </div>

          <div class="oga-public-person__content">
            ${profile.excerpt
              ? html`<p class="oga-public-person__excerpt">
                  ${profile.excerpt}
                </p>`
              : ""}
            ${biography.length
              ? html`
                  <section class="oga-profile-block">
                    <span class="oga-eyebrow">About</span>
                    <h2>Get to Know ${profile.name.split(" ")[0]}</h2>
                    ${biography.map((paragraph) => html`<p>${paragraph}</p>`)}
                  </section>
                `
              : ""}
            ${message.length
              ? html`
                  <section class="oga-public-person__message">
                    <span class="oga-eyebrow">Official Message</span>
                    <h2>A Message from ${profile.name.split(" ")[0]}</h2>
                    ${message.map((paragraph) => html`<p>${paragraph}</p>`)}
                  </section>
                `
              : ""}

            <div class="oga-public-person__actions">
              <a href="${ROOT}about" class="btn btn-ghost">
                <i class="fa-solid fa-arrow-left me-2"></i>
                Back to About
              </a>

              <button class="btn btn-gold" id="sharePersonBtn" type="button">
                <i class="fa-solid fa-share-nodes me-2"></i>
                Share Profile
              </button>
            </div>
          </div>
        </article>
      `,
      { width: "68rem" },
    )}
  `;
}

export function init(root) {
  document.title = currentProfileTitle;
  root.querySelector("#sharePersonBtn")?.addEventListener("click", async () => {
    const url = location.href.split("#")[0];

    try {
      if (navigator.share) {
        await navigator.share({
          title: document.title,
          text: "Meet this representative of OGA Awards.",
          url,
        });
      } else {
        await navigator.clipboard.writeText(url);
        notify.toast("success", "Profile link copied");
      }
    } catch {
      // The visitor may have cancelled sharing.
    }
  });
}
