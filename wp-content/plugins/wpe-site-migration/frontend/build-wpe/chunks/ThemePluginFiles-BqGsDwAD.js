import { G as K, Z as Q, C as i, _ as l, T as w, a3 as Y, a4 as F, a5 as Z, M as J, H as x, a6 as X, a7 as ee, P as te, a8 as se, a9 as ie, aa as U, ab as ne, ac as le, Q as E, ad as T, W as ae, N as oe, ae as q, af as re, B as ce, j as I, K as de, L as ue, ag as me, ah as pe, a1 as ge, a2 as he, ai as _e, aj as fe } from "./indexWPE-CFwy3ohh.js";
import { E as xe } from "./ExcludeFiles-B0XChpud.js";
const be = ({
  panelsOpen: e,
  items: n,
  selected: s,
  selectedOption: o,
  title: r,
  type: a,
  summary: d
}) => {
  const { enabled: g } = K(
    (f) => f.theme_plugin_files[a] || {}
  );
  if (Q(e, a) || !g)
    return null;
  if (["selected", "except"].includes(o) && s.length === 0)
    return /* @__PURE__ */ i.jsx("span", { className: "empty-warning", children: l("Empty selection", "wp-migrate-db") });
  const t = {
    muplugin_files: l("Selected mu-plugin files", "wp-migrate-db"),
    other_files: l("Selected other files", "wp-migrate-db"),
    root_files: l("Selected root files", "wp-migrate-db"),
    core_files: l("Export all Core files", "wp-migrate-db")
  }[a] || d;
  return /* @__PURE__ */ i.jsxs(i.Fragment, { children: [
    /* @__PURE__ */ i.jsx("div", { children: w(t) }),
    /* @__PURE__ */ i.jsx(
      Y,
      {
        selectedItems: s,
        totalItems: n,
        stageName: r,
        option: o
      }
    )
  ] });
}, we = "_notice_10gd4_1", je = "_title_10gd4_14 _text-base_iyx6q_21 _font-regular_iyx6q_1", ye = "_divider_10gd4_19", ve = "_list_10gd4_27", m = {
  notice: we,
  title: je,
  divider: ye,
  list: ve,
  "list-item": "_list-item_10gd4_36",
  "list-item-text": "_list-item-text_10gd4_48 _text-base_iyx6q_21 _font-regular_iyx6q_1"
}, Pe = () => /* @__PURE__ */ i.jsxs("div", { className: m.notice, children: [
  /* @__PURE__ */ i.jsx("h3", { className: m.title, children: l("Which root files should be migrated?", "wp-migrate-db") }),
  /* @__PURE__ */ i.jsx("hr", { className: m.divider }),
  /* @__PURE__ */ i.jsxs("ul", { className: m.list, children: [
    /* @__PURE__ */ i.jsxs("li", { className: m["list-item"], children: [
      /* @__PURE__ */ i.jsx(F, { name: "global:checkCircle", size: "sm", type: "success" }),
      /* @__PURE__ */ i.jsx("span", { className: m["list-item-text"], children: w(
        l(
          '<span class="include">Include</span> content files (documents, media) served by this site to prevent 404 errors at the destination.',
          "wp-migrate-db"
        )
      ) })
    ] }),
    /* @__PURE__ */ i.jsxs("li", { className: m["list-item"], children: [
      /* @__PURE__ */ i.jsx(F, { name: "global:xCircle", size: "sm", type: "error" }),
      /* @__PURE__ */ i.jsx("span", { className: m["list-item-text"], children: w(
        l(
          '<span class="exclude">Exclude</span> platform-specific files that may be incompatible with the destination.',
          "wp-migrate-db"
        )
      ) })
    ] }),
    /* @__PURE__ */ i.jsxs("li", { className: m["list-item"], children: [
      /* @__PURE__ */ i.jsx(F, { name: "global:xCircle", size: "sm", type: "error" }),
      /* @__PURE__ */ i.jsx("span", { className: m["list-item-text"], children: w(
        l(
          '<span class="exclude">Exclude</span> plugin-generated files as they often contain hard-coded paths and can be regenerated if needed.',
          "wp-migrate-db"
        )
      ) })
    ] })
  ] })
] }), Se = (e) => ({
  tables: "table",
  migrate: "migrate",
  import: "import",
  backup: "backup",
  media_files: "media",
  theme_files: "theme",
  themes: "theme",
  plugin_files: "plugin",
  plugins: "plugin",
  muplugin_files: "must-use plugin",
  muplugins: "must-use plugin",
  other_files: "other",
  others: "other",
  core_files: "core",
  core: "core",
  root_files: "root",
  root: "root",
  finalize: "finalize"
})[e.toLowerCase()] || e, Ee = {
  "panel-instructions": "_panel-instructions_1m3cp_1 _text-base_iyx6q_21 _font-regular_iyx6q_1"
}, Ne = (e, n, s) => {
  let o = [];
  if (!Array.isArray(n))
    return o;
  const r = n.map((a) => a.path);
  switch (s[`${e}_option`]) {
    case "selected":
      s[`${e}_selected`].forEach((a) => {
        r.includes(a) && o.push(a);
      });
      break;
    case "except":
      s[`${e}_excluded`].forEach((a) => {
        r.includes(a) && o.push(a);
      });
      break;
    case "active":
      n.forEach((a) => {
        a.active && o.push(a.path);
      });
      break;
    case "new_updated":
      n.forEach((a) => {
        const d = re(
          a.sourceVersion,
          a.destinationVersion
        );
        ["add", "none", "up"].includes(d) && o.push(a.path);
      });
      break;
    case "all":
      o = r;
      break;
  }
  return o;
};
function Oe(e, n, s, o, r) {
  const a = Ne(
    r,
    Object.values(n),
    e
  ), d = {
    themes: "theme_files",
    plugins: "plugin_files",
    muplugins: "muplugin_files",
    others: "other_files",
    core: "core_files",
    root: "root_files"
  }, { enabled: g = !1 } = e[d[r]] || {}, h = s.includes(d[r]), _ = oe(o, {
    name: `SELECTED_${r.toUpperCase()}_EMPTY`
  });
  return { enabled: g, isOpen: h, selected: a, selectionEmpty: _ };
}
const j = (e, n) => {
  const {
    theme_plugin_files: s,
    panelsOpen: o,
    current_migration: r,
    remote_site: a,
    local_site: d
  } = e, { status: g, intent: h } = r, _ = Z(e), p = J(), { title: u, type: t, panel_name: f, items: v } = n, N = () => h === "savefile" ? v : v.filter((c) => c.path.includes("wpe-site-migration") === !1), k = v.map((c) => c.path), z = (c) => {
    s[`${t}_option`] === "except" && e.updateExcluded(c, t), e.updateSelected(c, t);
  };
  let O = !1;
  const M = {
    ...["push", "pull"].includes(h) && {
      new_updated: x(
        l("New and updated %s versions", "wp-migrate-db"),
        Se(t)
      )
    },
    all: x(l("All %s", "wp-migrate-db"), t),
    active: x(l("Active %s", "wp-migrate-db"), t),
    selected: x(l("Selected %s", "wp-migrate-db"), t),
    except: x(
      l("All %s <b>except</b> those selected", "wp-migrate-db"),
      t
    )
  }, R = Object.entries(M).map(([c, S]) => ({
    value: c,
    label: w(S)
  })), { enabled: P, isOpen: L, selected: b, selectionEmpty: A } = Oe(
    s,
    v,
    o,
    g,
    t
  ), D = () => s[`${t}_option`] === "except" ? q(e.updateExcluded, k, b, t) : q(e.updateSelected, k, b, t), C = (c) => {
    const S = c.map((W) => W.path || W);
    s[`${t}_option`] === "except" ? e.updateExcluded(S, t) : e.updateSelected(S, t);
  };
  X.useEffect(() => {
    s[`${t}_option`] === "select" && p(e.updateSelected(b, t)), s[`${t}_option`] === "except" && e.updateExcluded(b, t);
  }, []), P && !L && (O = !0);
  const $ = [], V = s[`${t}_option`] === "selected" || s[`${t}_option`] === "except";
  O && $.push("has-divider"), P && $.push("enabled");
  const B = {
    themes: "theme",
    plugins: "plugin",
    muplugins: "must-use plugin",
    others: "file or directory",
    core: "file or directory",
    root: "file or directory"
  }, H = {
    muplugins: l(
      "Select any must-use plugins to be included in the migration.",
      "wp-migrate-db"
    ),
    others: l(
      "Select any other files and folders found in the <code>wp-content</code> directory to be included in the migration.",
      "wp-migrate-db"
    ),
    core: l(
      "Including WordPress core files ensures that the exported archive contains the exact version of WordPress installed on this site, which is helpful when replicating the site in a new environment. ",
      "wp-migrate-db"
    ),
    root: l(
      "Select any files and folders from your site's root directory to be included in the migration.",
      "wp-migrate-db"
    )
  }, G = ee(
    f,
    r,
    d,
    a
  );
  return /* @__PURE__ */ i.jsxs(
    te,
    {
      title: u,
      className: $.join(" "),
      panelName: f,
      disabled: _,
      writable: G,
      enabled: P,
      forceDivider: O,
      callback: (c) => ae(
        c,
        f,
        L,
        P,
        _,
        e.addOpenPanel,
        e.removeOpenPanel,
        () => p(T(f))
      ),
      toggle: T(f),
      hasInput: !0,
      bodyClass: "tpf-panel-body",
      panelSummary: /* @__PURE__ */ i.jsx(
        be,
        {
          ...e,
          disabled: _,
          items: N(),
          selectedOption: s[`${t}_option`],
          selected: b,
          title: u,
          type: f,
          summary: M[s[`${t}_option`]]
        }
      ),
      children: [
        /* @__PURE__ */ i.jsxs("div", { className: "tpf-panel-row", children: [
          /* @__PURE__ */ i.jsxs("div", { className: "tpf-panel-column", children: [
            ["others", "muplugins", "core", "root"].includes(t) && /* @__PURE__ */ i.jsxs("p", { className: Ee["panel-instructions"], children: [
              w(H[t]),
              t === "core" && /* @__PURE__ */ i.jsx(
                se,
                {
                  link: "https://deliciousbrains.com/wp-migrate-db-pro/doc/full-site-exports/",
                  content: l(
                    "Learn When to Include Core Files",
                    "wp-migrate-db"
                  ),
                  utmContent: "wordpress-core-files-panel",
                  utmCampaign: "wp-migrate-documentation",
                  anchorLink: "wordpress-core-files"
                }
              )
            ] }),
            ["themes", "plugins"].includes(t) && /* @__PURE__ */ i.jsx(
              ie,
              {
                legend: x(l("%s options", "wp-migrate-db"), t),
                hideLegend: !0,
                options: R,
                value: s[`${t}_option`],
                onChange: (c) => p(U(c, t))
              }
            ),
            t !== "core" && /* @__PURE__ */ i.jsx(
              ne,
              {
                id: `${t}-multiselect`,
                options: N(),
                extraLabels: "",
                stateManager: z,
                selected: b,
                visible: !0,
                disabled: !V,
                updateSelected: C,
                selectInverse: D,
                showOptions: !1,
                type: t,
                themePluginOption: s[`${t}_option`]
              }
            )
          ] }),
          !["core", "root"].includes(t) && /* @__PURE__ */ i.jsx(
            xe,
            {
              ...e,
              excludes: s[`${t}_excludes`],
              excludesUpdater: e.updateExcludes,
              type: t
            }
          ),
          t === "root" && /* @__PURE__ */ i.jsx("div", { className: "root-files-notice-wrapper", children: /* @__PURE__ */ i.jsx(Pe, {}) })
        ] }),
        t !== "core" && V && /* @__PURE__ */ i.jsx(
          le,
          {
            items: N(),
            onSelectAll: C,
            onDeselectAll: () => C([]),
            onInvertSelection: () => D()
          }
        ),
        A && s[`${t}_option`] === "selected" && /* @__PURE__ */ i.jsx(E, { type: "error", children: /* @__PURE__ */ i.jsx(E.Content, { children: x(
          l(
            "Please select at least one %s for migration",
            "wp-migrate-db"
          ),
          B[t]
        ) }) }),
        A && s[`${t}_option`] === "except" && /* @__PURE__ */ i.jsx(E, { type: "error", children: /* @__PURE__ */ i.jsx(E.Content, { children: x(
          l(
            "Please select at least one %s to exclude from migration",
            "wp-migrate-db"
          ),
          t === "themes" ? "theme" : "plugin"
        ) }) })
      ]
    }
  );
}, Ce = (e) => {
  const n = I("current_migration", e), s = I("local_site", e), o = I("remote_site", e), r = de("panelsOpen", e), a = ue("stages", e), d = me("status", e);
  return {
    theme_plugin_files: e.theme_plugin_files,
    current_migration: n,
    local_site: s,
    remote_site: o,
    panelsOpen: r,
    stages: a,
    status: d
  };
};
function y(e, n) {
  const s = {};
  return ["themes", "plugins", "muplugins", "others", "core", "root"].forEach(
    (o, r) => {
      const a = n === "pull" ? e.remote_site.site_details[o] : e.local_site.site_details[o], d = n === "pull" || n === "savefile" ? e.local_site.site_details[o] : e.remote_site.site_details[o];
      let g = a;
      const h = [], _ = (p) => {
        if (d) {
          let u = d[p];
          if (u && u[0].hasOwnProperty("version"))
            return u[0].version;
        }
        return null;
      };
      for (const p in g) {
        let u = g[p];
        if (!u)
          continue;
        let t = {
          name: u[0].name,
          path: u[0].path,
          active: u[0].active
        };
        ["plugins", "themes"].includes(o) && n !== "savefile" && (t = {
          ...t,
          sourceVersion: u[0].version,
          destinationVersion: _(p)
        }), h.push(t);
      }
      return s[o] = h;
    }
  ), s;
}
const $e = (e) => {
  const { intent: n } = e.current_migration, { themes: s } = y(e, n);
  return j(e, {
    title: l("Themes", "wp-migrate-db"),
    type: "themes",
    panel_name: "theme_files",
    items: s
  });
}, Fe = (e) => {
  const { intent: n } = e.current_migration, { plugins: s } = y(e, n);
  return j(e, {
    title: l("Plugins", "wp-migrate-db"),
    type: "plugins",
    panel_name: "plugin_files",
    items: s
  });
}, Ie = (e) => {
  const { intent: n } = e.current_migration, { muplugins: s } = y(e, n);
  return s.length === 0 ? null : j(e, {
    title: l("Must-Use Plugins", "wp-migrate-db"),
    type: "muplugins",
    panel_name: "muplugin_files",
    items: s
  });
}, Te = (e) => {
  const { intent: n } = e.current_migration, { others: s } = y(e, n);
  return s.length === 0 ? null : j(e, {
    title: l("Other Files", "wp-migrate-db"),
    type: "others",
    panel_name: "other_files",
    items: s
  });
}, ke = (e) => {
  const { intent: n } = e.current_migration, { core: s } = y(e, n);
  return n !== "savefile" || s.length === 0 ? null : j(e, {
    title: l("WordPress Core Files", "wp-migrate-db"),
    type: "core",
    panel_name: "core_files",
    items: s
  });
}, Me = (e) => {
  const { intent: n } = e.current_migration, { root: s } = y(e, n);
  return s.length === 0 ? null : j(e, {
    title: l("Root Files", "wp-migrate-db"),
    type: "root",
    panel_name: "root_files",
    items: s
  });
}, Le = (e) => /* @__PURE__ */ i.jsxs("div", { className: "theme-plugin-files", children: [
  /* @__PURE__ */ i.jsx($e, { ...e }),
  /* @__PURE__ */ i.jsx(Fe, { ...e }),
  /* @__PURE__ */ i.jsx(Ie, { ...e }),
  /* @__PURE__ */ i.jsx(Te, { ...e }),
  /* @__PURE__ */ i.jsx(ke, { ...e }),
  /* @__PURE__ */ i.jsx(Me, { ...e })
] }), We = ce(Ce, {
  toggleThemePluginFiles: T,
  updateTPFOption: U,
  updateSelected: fe,
  updateExcluded: _e,
  addOpenPanel: he,
  removeOpenPanel: ge,
  updateExcludes: pe
})(Le);
export {
  We as default
};
//# sourceMappingURL=ThemePluginFiles-BqGsDwAD.js.map
