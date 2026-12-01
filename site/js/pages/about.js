import { html } from "../../../shared/js/core/dom.js";
import { getResource } from "../../../shared/js/core/http.js";
import { ROOT } from "../../../shared/js/config/app.config.js";
import { featureGrid } from "../sections/sections.js";
import { pageHero, pageBody, timeline } from "../sections/page-sections.js";

export const title = "About";

export default async function about(ctx) {
  const [a, profiles] = await Promise.all([
    getResource("about"),
    getResource("people"),
  ]);

  return html`
    ${pageHero({
      eyebrow: a.kicker,
      title: a.title,
      lead: a.lead,
      crumbs: [{ label: "About" }],
    })}
    ${pageBody(html`
      <div class="row gy-5 gx-lg-5 align-items-start">
        <div class="col-lg-6">
          ${a.story.map((p) => html`<p class="fs-5">${p}</p>`)}
        </div>

        <div class="col-lg-5 offset-lg-1">
          <h2 class="h4 mb-4">
            ${ctx.occasion.name} ${ctx.occasion.edition} key dates
          </h2>
          ${timeline(ctx.occasion)}
        </div>
      </div>
    `)}
    ${featureGrid({
      title: a.valuesTitle,
      items: a.values,
      alt: true,
      eyebrow: "Our values",
    })}
    ${profiles.length
      ? html`
          <section class="oga-section oga-people-section">
            <div class="container">
              <div class="oga-people-heading">
                <span class="oga-eyebrow">The faces of OGA</span>
                <h2>Meet the People Behind OGA</h2>
                <p>
                  Meet the individuals representing and shaping the OGA
                  experience.
                </p>
              </div>

              <div class="row g-4">
                ${profiles.map(
                  (person) => html`
                    <div class="col-6 col-md-4 col-lg-3">
                      <article class="oga-card oga-person-profile-card">
                        <a
                          class="oga-person-profile-card__photo"
                          href="${ROOT}people/${encodeURIComponent(
                            person.slug,
                          )}"
                          aria-label="View ${person.name}'s profile"
                        >
                          <img
                            src="${person.photo
                              ? ROOT + person.photo
                              : ROOT + "assets/images/logo/logo.jpeg"}"
                            alt="${person.name}"
                            loading="lazy"
                          />
                        </a>

                        <div class="oga-person-profile-card__body">
                          <span class="oga-eyebrow">${person.category}</span>
                          <h3>${person.name}</h3>
                          <p class="oga-person-profile-card__title">
                            ${person.title}
                          </p>
                          ${person.excerpt
                            ? html`<p class="oga-person-profile-card__excerpt">
                                ${person.excerpt}
                              </p>`
                            : ""}
                          <a
                            class="oga-person-profile-card__link"
                            href="${ROOT}people/${encodeURIComponent(
                              person.slug,
                            )}"
                          >
                            View Profile
                            <i class="fa-solid fa-arrow-right"></i>
                          </a>
                        </div>
                      </article>
                    </div>
                  `,
                )}
              </div>
            </div>
          </section>
        `
      : ""}
  `;
}
