# Editors

Context: Form · Phase: deferred · Status: deferred

## Filament concept
Three editor fields: rich text (blocks, merge tags, mentions, attachments), Markdown with preview, and code with highlighting. Sources: `forms/rich-and-code-editors.md`, `forms/rich-editor.md`, `forms/markdown-editor.md`, `forms/code-editor.md`, `forms/hidden-and-misc-fields.md`.

## Laravel mechanics
Alpine components wrap TipTap, a patched EasyMDE and CodeMirror. A PHP TipTap library normalises and renders documents, attachments use Livewire uploads and filesystem disks, and models can hold rich content configuration.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `RichEditorDefinition`, `MarkdownEditorDefinition`, `CodeEditorDefinition` | Toolbar, limits, language |
| Domain | `ToolbarButton`, `CodeLanguage` | Closed enums |
| Application | `RenderRichContent` | Normalise, render, sanitise |
| Shared port | `HtmlSanitizer` | Mandatory on output |
| Form port | `FileStorage` | Attachments |
| UI | `Builder\RichEditor`, `MarkdownEditor`, `CodeEditor` | Fluent builders |
| UI | `FormType` compilers | Text-based form types with transformers |
| UI | Stimulus `bk-rich-editor`, `bk-markdown-editor`, `bk-code-editor` | TipTap and CodeMirror 6 |

### Intended rules
- All stored HTML, Markdown and JSON documents are user input. They will be sanitised on output, every time.
- JSON documents will be limited in size and depth before parsing.
- Attachments will follow the same firewall, CSRF and voter checks as [file upload](file-upload.md), and image references must belong to the current object.
- Markdown would use `twig/markdown-extra` with CommonMark, both optional.
- Length limits count visible text for rich content.
- Editors must keep labels, errors and keyboard escape accessible.

## Usage
```php
RichEditor::make('body')
    ->toolbarButtons([ToolbarButton::Bold, ToolbarButton::Italic, ToolbarButton::Link])
    ->maxLength(5000);

MarkdownEditor::make('notes');

CodeEditor::make('snippet')->language(CodeLanguage::Php)->wrap();
```

```twig
<div class="bk-rich-editor" data-controller="bk-rich-editor">{{ form_widget(form) }}</div>
```

## Differences and gaps
- The whole group is beyond v0.1.
- Filament's patched EasyMDE will not be copied. Whether Markdown uses CodeMirror 6 instead is open.
- A PHP renderer for TipTap documents is not in the [dependencies](../../dependencies.md); one must be chosen before JSON storage is offered.
- Custom blocks, merge tags, mentions, text colors, grids, plugins and image resizing need a separate design.
- Loading custom language or extension modules from a URL is dropped; modules will be registered at build time.
- Always-public Markdown attachments will not be copied; private storage stays the default.
- Content fakers are deferred; Foundry factories can supply strings.
