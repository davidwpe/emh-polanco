import { B as F, C as e, D as L, _ as t, E as A, F as q, G as P, H as O, J as v, K as $, L as G, M as S, N as D, P as U, O as g, Q as b, T as R, V as C, W as B, s as H, X as J, Y as V, Z as K, $ as Q, a0 as W, a1 as X, a2 as Y } from "./indexWPE-CFwy3ohh.js";
import { E as Z } from "./ExcludeFiles-B0XChpud.js";
const ee = "_options_dgcpz_7", ie = "_option_dgcpz_7", l = {
  "media-files-body": "_media-files-body_dgcpz_1",
  options: ee,
  option: ie,
  "option-label": "_option-label_dgcpz_25 _text-base_iyx6q_21 _font-medium_iyx6q_5",
  "option-description": "_option-description_dgcpz_30 _text-sm_iyx6q_15 _font-regular_iyx6q_1",
  "option-chip": "_option-chip_dgcpz_35",
  "option-datepicker": "_option-datepicker_dgcpz_39",
  "radio-wrapper": "_radio-wrapper_dgcpz_43",
  "radio-input": "_radio-input_dgcpz_49 _sr-only_19hrq_96 _sr-only_e5q2n_4"
}, ae = (i) => ({
  media_files: i.media_files
}), te = ({ media_files: i, updateMFDate: a }) => {
  const s = i.date;
  let o;
  return !s || s === "" ? o = /* @__PURE__ */ new Date() : o = new Date(s), /* @__PURE__ */ e.jsx(
    L,
    {
      name: "media-since-date-time",
      type: "datetime-local",
      value: A(o),
      onChange: (n) => {
        a(new Date(n.target.value).toISOString());
      },
      additionalAttributes: {
        "aria-label": t(
          "Upload media that were added or updated after date and time",
          "wp-migrate-db"
        )
      }
    }
  );
}, se = F(ae, { updateMFDate: q })(te), ne = {
  "summary-details": "_summary-details_qerre_1 _text-sm_iyx6q_15 _font-regular_iyx6q_1"
}, oe = () => {
  const i = P((d) => d.media_files), { option: a, last_migration: s, date: o } = i, n = t(
    "since the beginning of time will be migrated",
    "wp-migrate-db"
  ), c = {
    new_subsequent: s ? O(
      t("since %s will be migrated", "wp-migrate-db"),
      v(s)
    ) : n,
    new: o ? O(
      t("since %s will be migrated", "wp-migrate-db"),
      v(o)
    ) : n,
    all: n
  };
  return /* @__PURE__ */ e.jsx("div", { className: ne["summary-details"], children: c[a] || n });
}, le = (i) => {
  const a = i.profiles.profile_loading, s = $("panelsOpen", i), o = G("status", i), { loaded_profile: n } = i.profiles;
  return {
    isLoading: a,
    panel_info: i.panels,
    migration: i.migrations,
    current_migration: i.migrations.current_migration,
    addons: i.addons,
    media_files: i.media_files,
    status: o,
    panelsOpen: s,
    loaded_profile: n
  };
}, de = {
  pull: t("Pull", "wp-migrate-db"),
  push: t("Push", "wp-migrate-db"),
  savefile: t("Export", "wp-migrate-db")
}, re = (i) => {
  const { selected: a, labelledby: s } = i;
  return /* @__PURE__ */ e.jsxs("div", { className: l["radio-wrapper"], children: [
    /* @__PURE__ */ e.jsx(
      "div",
      {
        className: Q.control,
        "aria-hidden": "true",
        "data-state": a ? "checked" : "unchecked"
      }
    ),
    /* @__PURE__ */ e.jsx(
      "input",
      {
        className: l["radio-input"],
        type: "radio",
        name: "media-option",
        checked: a,
        "aria-labelledby": s,
        readOnly: !0
      }
    )
  ] });
}, N = (i) => {
  const {
    description: a,
    currentOption: s,
    intent: o,
    optionName: n,
    postDescription: c,
    className: d,
    label: m
  } = i, w = S(), _ = (f) => {
    if (s === f)
      return null;
    w(i.setMediaOption(f));
  }, r = `media-${n}`;
  return (
    // eslint-disable-next-line jsx-a11y/click-events-have-key-events, jsx-a11y/no-static-element-interactions
    /* @__PURE__ */ e.jsxs(
      "div",
      {
        onClick: () => {
          _(n);
        },
        className: `${l.option} ${d || ""}`,
        children: [
          /* @__PURE__ */ e.jsx(
            re,
            {
              labelledby: r,
              selected: n === s
            }
          ),
          /* @__PURE__ */ e.jsxs("div", { children: [
            /* @__PURE__ */ e.jsx("span", { id: r, className: l["option-label"], children: O(m, de[o]) }),
            /* @__PURE__ */ e.jsx("div", { className: l["option-description"], children: a }),
            c && /* @__PURE__ */ e.jsx("div", { className: l["option-chip"], children: /* @__PURE__ */ e.jsx(V, { label: c, size: "sm" }) }),
            /* @__PURE__ */ e.jsx("div", { className: l["option-datepicker"], children: n === "new" && s === "new" && /* @__PURE__ */ e.jsx(se, {}) })
          ] })
        ]
      }
    )
  );
}, ce = (i) => {
  const { media_files: a, panelsOpen: s, status: o, migration: n } = i, { current_migration: c, local_site: d } = n, { intent: m, twoMultisites: w, localSource: _ } = c, { enabled: r } = a, f = S(), h = typeof a.available < "u" && !a.available, E = D(o, {
    name: "MF_INVALID_DATE"
  }), T = D(o, {
    name: "MF_OPTION_NULL"
  }), k = P((p) => p.multisite_tools), z = () => {
    const p = _ && d.is_multisite === "false" || !_ && d.is_multisite === "true";
    return !w && p ? t(
      "Copies all files to the uploads folder of the subsite",
      "wp-migrate-db"
    ) : t(
      "Copies all files from the uploads folder of the subsite",
      "wp-migrate-db"
    );
  }, u = {
    all: t("All uploads", "wp-migrate-db"),
    new: t("New and modified uploads by date", "wp-migrate-db"),
    new_subsequent: t("New and modified uploads", "wp-migrate-db")
  }, x = {
    all: k.enabled ? z() : t("Copies all files from the uploads folder", "wp-migrate-db"),
    new: t(
      "Copies new and modified files after a specific date",
      "wp-migrate-db"
    ),
    new_subsequent: t(
      "Copies new and modified files since the last migration",
      "wp-migrate-db"
    )
  }, I = (p) => !K(s, "media_files") && a.option && a.enabled ? /* @__PURE__ */ e.jsxs(e.Fragment, { children: [
    u[a.option],
    /* @__PURE__ */ e.jsx(oe, {})
  ] }) : null, M = s.includes("media_files");
  let y = !1;
  r && !M && (y = !0);
  const j = [];
  return y && j.push("has-divider"), r && j.push("enabled"), /* @__PURE__ */ e.jsx("div", { className: "media-files", children: /* @__PURE__ */ e.jsx(
    U,
    {
      title: t("Media Uploads", "wp-migrate-db"),
      className: j.join(" "),
      panelName: "media_files",
      disabled: h,
      enabled: r,
      panelSummary: /* @__PURE__ */ e.jsx(I, { disabled: h, labels: u, ...i }),
      forceDivider: y,
      callback: (p) => B(
        p,
        "media_files",
        M,
        r,
        h,
        i.addOpenPanel,
        i.removeOpenPanel,
        () => f(H(J))
      ),
      toggle: C(),
      hasInput: !0,
      children: /* @__PURE__ */ e.jsxs("div", { className: l["media-files-body"], children: [
        /* @__PURE__ */ e.jsxs("div", { className: "media-files-inner-wrap", children: [
          /* @__PURE__ */ e.jsxs("div", { className: l.options, children: [
            /* @__PURE__ */ e.jsx(
              N,
              {
                description: x.new_subsequent,
                label: u.new_subsequent,
                postDescription: a.last_migration && a.last_migration !== "" ? v(a.last_migration) : "",
                currentOption: a.option,
                optionName: "new_subsequent",
                intent: m,
                setMediaOption: g
              }
            ),
            /* @__PURE__ */ e.jsx(
              N,
              {
                description: x.all,
                label: u.all,
                currentOption: a.option,
                optionName: "all",
                intent: m,
                setMediaOption: g
              }
            ),
            /* @__PURE__ */ e.jsx(
              N,
              {
                description: x.new,
                label: u.new,
                currentOption: a.option,
                optionName: "new",
                intent: m,
                setMediaOption: g,
                className: "option-wrap"
              }
            )
          ] }),
          /* @__PURE__ */ e.jsx(
            Z,
            {
              ...i,
              excludes: a.excludes,
              excludesUpdater: i.updateMFExcludes,
              type: "media"
            }
          )
        ] }),
        E && /* @__PURE__ */ e.jsx(b, { type: "error", children: /* @__PURE__ */ e.jsx(b.Content, { children: R(
          t(
            'The date selected <a href="https://www.youtube.com/watch?v=G3AfIvJBcGo" target="_blank" rel="noopener noreferrer">is in the future</a>, please select a valid date.',
            "wp-migrate-db"
          )
        ) }) }),
        T && /* @__PURE__ */ e.jsx(b, { type: "error", children: /* @__PURE__ */ e.jsx(b.Content, { children: t("Please select a media option above.", "wp-migrate-db") }) })
      ] })
    }
  ) });
}, ue = F(le, {
  toggleMediaFiles: C,
  setMediaOption: g,
  addOpenPanel: Y,
  removeOpenPanel: X,
  updateMFExcludes: W,
  updateMFDate: q
})(ce);
export {
  ue as default
};
//# sourceMappingURL=MediaFiles-DH1WRgOA.js.map
