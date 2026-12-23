"use client";

import { Pencil, Plus } from "lucide-react";
import Link from "next/link";
import { useParams } from "next/navigation";
import { useState } from "react";
import { RequireRole } from "@/components/RequireRole";
import { Alert, Badge, Button, Card, EmptyState, Field, Input, Modal, PageHeader, Select, Spinner, cx } from "@/components/ui";
import { api, ApiError } from "@/lib/api";
import { componentLabel, components, formatDateTime } from "@/lib/format";
import type { Cell, ClassRecord, Column, Component, RecordRow } from "@/lib/types";
import { useData } from "@/lib/useData";

export default function Page() {
  return (
    <RequireRole roles={["TEACHER"]}>
      <Loader />
    </RequireRole>
  );
}

function Loader() {
  const { id } = useParams<{ id: string }>();
  const { data, error } = useData<ClassRecord>(`class-records/${id}`);

  if (error) return <Alert>{error}</Alert>;
  if (!data) return <Spinner />;
  return <Record key={id} initial={data} />;
}

type Editing = { row: RecordRow; column: Column };

function Record({ initial }: { initial: ClassRecord }) {
  // Every change returns the whole record, so the computed grades are always the server's.
  const [data, setData] = useState(initial);
  const [error, setError] = useState("");
  const [busy, setBusy] = useState(false);
  const [item, setItem] = useState<Column | "new" | null>(null);
  const [editing, setEditing] = useState<Editing | null>(null);
  const { record, weights, students } = data;
  const path = `class-records/${record.class_record_id}`;

  async function send(url: string, method: string, body?: object) {
    setError("");
    setData(await api<ClassRecord>(url, { method, body }));
  }

  async function publish() {
    if (!window.confirm("Publish these grades? Students and the Principal will see them.")) return;
    setBusy(true);
    try {
      await send(`${path}/publish`, "POST");
    } catch (e) {
      setError((e as ApiError).message);
    } finally {
      setBusy(false);
    }
  }

  const groups = components.map((component) => ({
    component,
    columns: data.columns.filter((c) => c.component === component),
  }));

  return (
    <>
      <PageHeader
        title={`${record.subject} · ${record.trimester}`}
        subtitle={`${record.grade_level} · Section ${record.section}`}
        actions={
          <>
            <Button variant="secondary" onClick={() => setItem("new")}>
              <Plus className="size-4" /> Add item
            </Button>
            {(!record.published_at || data.outdated > 0) && (
              <Button onClick={publish} loading={busy} disabled={!!data.blocker}>
                {record.published_at ? "Publish updates" : "Publish grades"}
              </Button>
            )}
          </>
        }
      />

      <div className="mb-4 space-y-3">
        {error && <Alert>{error}</Alert>}
        <p className="text-sm text-slate-600">
          {record.published_at ? (
            <Badge tone="green">Published {formatDateTime(record.published_at)}</Badge>
          ) : (
            <Badge tone="amber">Not published</Badge>
          )}{" "}
          {weights ? (
            components.map((c) => `${componentLabel[c]} ${weights[c.toLowerCase() as keyof typeof weights]}%`).join(" · ")
          ) : (
            <Link href="/grade-components" className="font-medium text-brand-700 underline">
              Set the component weights
            </Link>
          )}
        </p>
        {data.blocker && (!record.published_at || data.outdated > 0) && <Alert>Cannot publish yet. {data.blocker}</Alert>}
        {data.outdated > 0 && (
          <Alert>
            {data.outdated} student(s) have grades that differ from what is published. Students still see the published ones.
          </Alert>
        )}
      </div>

      <Card className="overflow-x-auto">
        {students.length === 0 ? (
          <EmptyState title="No students in this section yet" />
        ) : (
          <table className="w-full border-collapse text-sm">
            <thead className="bg-slate-50 text-xs text-slate-600">
              <tr>
                <th rowSpan={2} className="sticky left-0 z-10 border-b border-r border-slate-200 bg-slate-50 px-3 py-2 text-left">
                  Student
                </th>
                {groups.map((g) => (
                  <th key={g.component} colSpan={g.columns.length + 1} className="border-b border-r border-slate-200 px-3 py-2">
                    {componentLabel[g.component]}
                  </th>
                ))}
                <th rowSpan={2} className="border-b border-slate-200 px-3 py-2">Initial</th>
                <th rowSpan={2} className="border-b border-slate-200 px-3 py-2">Final</th>
                <th rowSpan={2} className="border-b border-slate-200 px-3 py-2">Remark</th>
              </tr>
              <tr>
                {groups.map((g) => [
                  ...g.columns.map((c) => (
                    <th key={c.key} className="border-b border-slate-200 px-2 py-2 font-medium">
                      <span className="mx-auto block max-w-28 truncate" title={c.title}>{c.title}</span>
                      <span className="flex items-center justify-center gap-1 font-normal text-slate-400">
                        {c.source === "quiz" ? "Quiz" : "Item"} · {c.max_score}
                        {c.source === "item" && (
                          <button type="button" aria-label={`Edit ${c.title}`} onClick={() => setItem(c)} className="hover:text-brand-700">
                            <Pencil className="size-3" />
                          </button>
                        )}
                      </span>
                    </th>
                  )),
                  <th key={g.component} className="border-b border-r border-slate-200 px-2 py-2">Weighted</th>,
                ])}
              </tr>
            </thead>
            <tbody className="divide-y divide-slate-100">
              {students.map((row) => (
                <tr key={row.student_id}>
                  <td className="sticky left-0 z-10 whitespace-nowrap border-r border-slate-200 bg-white px-3 py-1.5 font-medium">
                    {row.name}
                  </td>
                  {groups.map((g) => [
                    ...g.columns.map((c) => (
                      <td key={c.key} className="px-1 py-1 text-center">
                        <ScoreButton cell={row.cells[c.key]} label={`${row.name}, ${c.title}`} onClick={() => setEditing({ row, column: c })} />
                      </td>
                    )),
                    <td key={g.component} className="border-r border-slate-200 px-2 text-center text-slate-600">
                      {row.components[g.component].weighted ?? "–"}
                    </td>,
                  ])}
                  <td className="px-3 text-center">{row.initial_grade ?? "–"}</td>
                  <td className="px-3 text-center font-semibold">{row.final_grade ?? "–"}</td>
                  <td className="px-3 text-center">
                    {row.remark && <Badge tone={row.remark === "Passed" ? "green" : "red"}>{row.remark}</Badge>}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </Card>

      {data.changes.length > 0 && (
        <>
          <h2 className="mb-3 mt-8 font-semibold">Changes to published grades</h2>
          <Card>
            <ul className="divide-y divide-slate-100 text-sm">
              {data.changes.map((c) => (
                <li key={c.change_id} className="px-4 py-3">
                  <p className="font-medium">
                    {c.student}: {c.old_final} → {c.new_final}{" "}
                    <span className="font-normal text-slate-500">(initial {c.old_initial} → {c.new_initial})</span>
                  </p>
                  <p className="text-xs text-slate-500">{c.reason} · {c.changed_by} · {formatDateTime(c.changed_at)}</p>
                </li>
              ))}
            </ul>
          </Card>
        </>
      )}

      {item && <ItemForm item={item} path={path} send={send} onClose={() => setItem(null)} />}
      {editing && <ScoreForm {...editing} path={path} send={send} onClose={() => setEditing(null)} />}
    </>
  );
}

function ScoreButton({ cell, label, onClick }: { cell: Cell; label: string; onClick: () => void }) {
  return (
    <button
      type="button"
      onClick={onClick}
      aria-label={label}
      title={cell.corrected ? "Corrected by you" : undefined}
      className={cx(
        "min-w-16 rounded-md px-2 py-1 hover:bg-slate-100",
        cell.missing && "bg-red-50 text-xs font-medium text-red-700",
        cell.excused && "text-xs text-slate-400",
        cell.corrected && "underline decoration-dotted underline-offset-4",
      )}
    >
      {cell.missing ? "Missing" : cell.excused ? "Excused" : cell.score}
    </button>
  );
}

type Send = (url: string, method: string, body?: object) => Promise<void>;

/** Runs a change, keeps the dialog open with the message if it is refused. */
function useSubmit(onClose: () => void) {
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");

  async function run(action: () => Promise<void>) {
    setBusy(true);
    setError("");
    try {
      await action();
      onClose();
    } catch (e) {
      setError((e as ApiError).message);
      setBusy(false);
    }
  }

  return { busy, error, run };
}

function ScoreForm({ row, column, path, send, onClose }: Editing & { path: string; send: Send; onClose: () => void }) {
  const cell = row.cells[column.key];
  const [score, setScore] = useState(cell.score?.toString() ?? "");
  const { busy, error, run } = useSubmit(onClose);
  const save = (value: number | null, excused = false) =>
    run(() => send(`${path}/scores`, "PUT", { key: column.key, student_id: row.student_id, score: value, excused }));

  return (
    <Modal title={row.name} onClose={onClose}>
      <form
        onSubmit={(e) => {
          e.preventDefault();
          save(Number(score));
        }}
        className="space-y-4"
      >
        {error && <Alert>{error}</Alert>}
        <Field label={`${column.title} (highest ${column.max_score})`}>
          <Input type="number" step="0.01" min={0} max={column.max_score} required autoFocus value={score} onChange={(e) => setScore(e.target.value)} />
        </Field>
        <div className="flex flex-wrap justify-end gap-2">
          {(cell.corrected || cell.excused || (column.source === "item" && cell.score !== null)) && (
            <Button type="button" variant="ghost" disabled={busy} onClick={() => save(null)}>
              {column.source === "quiz" ? "Use quiz score" : "Clear"}
            </Button>
          )}
          <Button type="button" variant="secondary" disabled={busy} onClick={() => save(null, true)}>Excuse</Button>
          <Button type="button" variant="secondary" disabled={busy} onClick={() => save(0)}>Give 0</Button>
          <Button type="submit" loading={busy}>Save</Button>
        </div>
      </form>
    </Modal>
  );
}

function ItemForm({ item, path, send, onClose }: { item: Column | "new"; path: string; send: Send; onClose: () => void }) {
  const existing = item === "new" ? null : item;
  const { busy, error, run } = useSubmit(onClose);

  function submit(e: React.FormEvent<HTMLFormElement>) {
    e.preventDefault();
    const body = Object.fromEntries(new FormData(e.currentTarget));
    run(() => send(`${path}/items${existing ? `/${existing.id}` : ""}`, existing ? "PUT" : "POST", body));
  }

  function remove() {
    if (window.confirm(`Remove "${existing!.title}" and its scores?`)) {
      run(() => send(`${path}/items/${existing!.id}`, "DELETE"));
    }
  }

  return (
    <Modal title={existing ? "Edit item" : "Add an item done outside the system"} onClose={onClose}>
      <form onSubmit={submit} className="space-y-4">
        {error && <Alert>{error}</Alert>}
        <Field label="Component">
          <Select name="component" defaultValue={existing?.component ?? ("PERFORMANCE_TASKS" satisfies Component)}>
            {components.map((c) => <option key={c} value={c}>{componentLabel[c]}</option>)}
          </Select>
        </Field>
        <Field label="Title">
          <Input name="title" defaultValue={existing?.title} maxLength={200} required />
        </Field>
        <Field label="Highest possible score">
          <Input name="max_score" type="number" step="0.01" min={1} max={10000} defaultValue={existing?.max_score} required />
        </Field>
        <div className="flex justify-between gap-2">
          {existing ? <Button type="button" variant="danger" disabled={busy} onClick={remove}>Remove</Button> : <span />}
          <Button type="submit" loading={busy}>Save</Button>
        </div>
      </form>
    </Modal>
  );
}
