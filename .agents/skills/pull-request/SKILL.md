---
name: pull-request
description: "Use when drafting or updating a GitHub pull request description."
metadata:
  credits:
    skill: show-me
    author: Dex Horthy
    organisation: Humanlayer
    url: "https://github.com/humanlayer/skills/blob/main/plugins/show-me/skills/show-me/SKILL.md"
---

## Branch

Before opening the PR, create and switch to a branch named `{issue_number}-{short_title}`, for example `123-corriger_export_utilisateurs`. Use the related GitHub issue number and a short title summarizing the change, with lowercase ASCII words separated by underscores. The branch name must match `^[0-9]+-[a-z0-9]+(?:_[a-z0-9]+)*$`. Reuse an existing branch only if it follows this format for the same issue and change. If the issue number is unknown, ask for it before creating the branch.

## Commit messages and PR title

Follow [the Git conventions](../../../ADR/001-git.md). Keep issue references out of the PR title and every commit subject, body, and footer. This includes suffixes like `(#123)`, references like `owner/repo#123`, closing keywords like `Fixes #123`, and issue URLs.

Before pushing, check the full messages of outgoing commits with `git log --format=%B <base>..HEAD`. If existing commits already reference the issue, flag them without rewriting history unless the user asks.

## Assignee

Assign the PR to the requesting user. With GitHub CLI authenticated as that user, use `gh pr create --assignee @me` when creating the PR, or `gh pr edit <pr_number> --add-assignee @me` for an existing PR. If the authenticated account differs from the requesting user, use their verified GitHub login instead. Verify that the PR's assignees include the user before reporting completion.

## PR body

Use this template for writing the PR body:

```markdown
## Summary

<diagram, diff-sketch, or tree>

## Issue

<GitHub issue URL>

## Evidence

- **Before (when available):** <local baseline capture or actual failing check>
- **After:** <attached screenshot or video from local verification, or actual test output>

## Merge Danger

**Door:** <one-way or two-way>

<optional: description>

**Blast Radius:** <one-word description>

<optional: potential ramifications of merge>

## QA

[https://qa-{issue_number}.qa.cap-collectif.com](https://qa-{issue_number}.qa.cap-collectif.com)
```

## Sections

Skip all preambles and keep prose brief. Use the user's domain language from `GLOSSARY.md`.

### Summary

Pick the smallest view that makes the key point clear.

- Show logic or an algorithm as pseudocode:

```text
on(save)
  if content is unchanged
    return cached result
  write new content
  return fresh result
```

- Show runtime control flow as a call tree:

```text
submitForm
  createSession
    persistPrompt
    launchAgent
  navigateToSession
```

- Show UI structure as a component tree, including state and module boundaries that matter:

```text
<SessionPage> (apps/example/src/routes/session.tsx)
  useSessionEvents()
  <SessionToolbar>
    <RunSkillButton> (packages/ui)
```

- Show file responsibility or a broad refactor as a shallow file tree:

```text
src/
├── commands/       # parses user actions
├── sessions/       # owns session state
└── transport/      # sends API requests
```

- Show component interaction, control flow, or data flow with Mermaid:

```mermaid
sequenceDiagram
    participant User
    participant UI
    participant Daemon
    User->>UI: choose command
    UI->>Daemon: send expanded prompt
    Daemon-->>UI: stream result
```

- Use `diff` when the point is what changes and the surrounding shape already exists. Match the diff shape to the topic.

For a component change:

```diff
 <SessionPage>
   useSessionEvents()
   <SessionToolbar>
+    <RunSkillButton />
   <SessionTimeline>
+    <SkillResultCard />
```

For a file-layout change:

```diff
 src/
 ├── commands/
+│   └── show-me.ts       # expands the slash command
 ├── sessions/
-└── transport.ts
+└── transport/
+    ├── client.ts
+    └── stream.ts
```

For a call-tree or call-stack change:

```diff
 submitForm
   createSession
     persistPrompt
+    expandSkillMention
     launchAgent
-  navigateToSession
+  navigateToSession
+    subscribeToEvents
```

For a state or control-flow change:

```diff
 on(save)
-  write content
+  if content is unchanged
+    return cached result
+  write new content
+  invalidate cache
```

- Show the whole block when most of it is new, when omitted context would hide ownership or order, or when the user needs a copyable target shape:

```ts
function expandSkill(command: string): string {
  const skillName = command.slice(1);
  return `use the ${skillName} skill`;
}
```

#### Guidance

Place each visual next to the short text it supports. Keep only the calls, files, props, states, and boundaries needed to answer the user's current question or the options to resolve the current discussion point.

You may use one of these, you may use several, it is unlikely you will use all of them. Use your judgement and don't overwhelm the user.

### Evidence

For observable UI changes, attach a screenshot of the result or a short video of the interaction from the running local platform. Reuse `/implement` captures when they show the current PR behavior. Otherwise, run the affected flow locally and capture it. Include the local route and the steps or scenario shown. Show the before state from the local baseline when feasible. Mockups, generated media, and reconstructed screens are ineligible as evidence.

When authorized to create or update the PR, attach the media in its **Evidence** section. Check `gh pr create --help` or `gh pr edit --help` for `--attach`. Use it with `--body-file` and reference each local file in the Evidence section so GitHub CLI puts the uploaded media there. If the installed CLI lacks the flag, use the GitHub PR editor's file attachment control when available. Inspect the saved PR body to confirm it references the uploaded media. Keep media files out of Git. [GitHub CLI attachment docs](https://docs.github.com/en/github-cli/github-cli/attaching-files-with-github-cli)

For a draft body or if upload is blocked, provide the local media file with the draft or completion message and state that it is pending upload. If visual proof is unavailable or inapplicable, state why and include the actual targeted test or command and its observed result.

### Merge Danger

Describe whether it's a one-way or two-way door. You can walk back through two-way doors, but not one-way doors. A PR that is cheap to roll back is lower risk. Changes that involve destructive actions or hard-to-reverse decisions are one-way doors.

The blast radius is the potential impact or scope of the changes introduced by this PR. Consider all possibilities. Examples are layout shift, breakages for consumers, mobile responsiveness, etc.

### Issue

Link to the related GitHub issue once, in this section only.

### QA

Replace `{issue_number}` in the QA link with the related GitHub issue number.
