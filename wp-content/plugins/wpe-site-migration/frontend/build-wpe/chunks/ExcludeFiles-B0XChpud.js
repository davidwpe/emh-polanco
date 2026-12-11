import { C as t, _ as p, ak as N, G as q, T as E, H as k } from "./indexWPE-CFwy3ohh.js";
const C = "_textarea_va418_8", P = "_title_va418_20 _text-base_iyx6q_21 _font-medium_iyx6q_5", R = "_description_va418_26 _text-base_iyx6q_21 _font-regular_iyx6q_1", r = {
  "excludes-wrap": "_excludes-wrap_va418_1",
  textarea: C,
  "text-wrapper": "_text-wrapper_va418_14",
  title: P,
  description: R,
  "sr-only": "_sr-only_va418_32 _sr-only_e5q2n_4"
}, z = (e) => {
  const d = (i) => {
    e.excludesUpdater(i.target.value, e.type);
  }, _ = `exclude-files-${e.type}`, u = ({ type: i }) => {
    const { current_migration: x, local_site: m, remote_site: h } = q(
      (c) => c.migrations
    ), g = () => {
      const { intent: c } = x, o = c === "pull", n = o ? h : m, {
        themes_path: w,
        plugins_path: y,
        muplugins_path: v,
        content_dir: f,
        root_path: b
      } = n.site_details, s = o ? n.path : n.this_path, a = (l, j) => l === void 0 ? null : l.replace(j, "").replace(/^\/|\/$/g, "");
      switch (i) {
        case "themes":
          return a(w, s) ?? "wp-content/themes";
        case "plugins":
          return a(y, s) ?? "wp-content/plugins";
        case "muplugins":
          return a(v, s) ?? "wp-content/mu-plugins";
        case "media":
          const l = o ? n.wp_upload_dir : n.this_wp_upload_dir;
          return a(l, s) ?? "wp-content/uploads";
        case "others":
          return a(f, s) ?? "wp-content";
        case "root":
          return a(b, s) ?? "/";
        default:
          return "";
      }
    };
    return /* @__PURE__ */ t.jsx("p", { className: r.description, children: E(
      k(
        p(
          'Use <a href="%s" target="_blank" rel="noopener noreferrer">gitignore patterns</a> to exclude files relative to <code>%s</code>',
          "wp-migrate-db"
        ),
        "https://deliciousbrains.com/wp-migrate-db-pro/doc/ignored-files/",
        g()
      )
    ) });
  };
  return /* @__PURE__ */ t.jsxs("div", { className: r["excludes-wrap"], children: [
    /* @__PURE__ */ t.jsxs("div", { className: r["text-wrapper"], children: [
      /* @__PURE__ */ t.jsxs("h4", { className: r.title, id: _, children: [
        p("Excluded Files", "wp-migrate-db"),
        /* @__PURE__ */ t.jsxs("span", { className: r["sr-only"], children: [
          " ",
          e.type
        ] })
      ] }),
      /* @__PURE__ */ t.jsx(u, { type: e.type })
    ] }),
    /* @__PURE__ */ t.jsx(
      N,
      {
        name: `exclude-files-${e.type}`,
        onChange: d,
        value: e.excludes || "",
        labelledBy: _,
        className: r.textarea,
        resize: "none",
        additionalAttributes: { spellCheck: !1 }
      }
    )
  ] });
};
export {
  z as E
};
//# sourceMappingURL=ExcludeFiles-B0XChpud.js.map
