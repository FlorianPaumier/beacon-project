# File upload

Context: Form · Phase: 2 · Status: spike

## Filament concept
One or many files with type and size limits, previews, reordering and download links, stored on a disk when the form is saved. Sources: `forms/file-upload.md`, `forms/schemas-livewire-integration.md`.

## Laravel mechanics
Livewire uploads to temporary storage; the field keeps paths in client-visible state and moves files to a filesystem disk on dehydrate. FilePond and Cropper.js drive the browser. Upload restriction and path tampering protection are opt-in.

## Beacon design
| Layer | Class | Role |
|---|---|---|
| Domain | `FileUploadDefinition`, `UploadPolicy` | Multiple, counts, sizes, allowed types, visibility |
| Domain | `TemporaryFile` | Identifier, original name, size, detected type, owner binding (user, component, field), expiry |
| Domain | `StoredFile` | Identifier, original name, size, detected type; exists only after promotion |
| Application | `StoreTemporaryFile`, `RemoveFile`, `PromoteFiles` | Upload, removal, commit after valid submit |
| Application | `FileStorage` (port) | Temporary then permanent storage |
| Infrastructure | `Local\LocalFileStorage`, `Flysystem\FlysystemFileStorage` | Adapters |
| UI | `Builder\FileUpload` | Fluent builder |
| UI | `FormType\FileUploadType` | `FileType` input plus server-held references |
| UI | `Live\FileUploadActions` | Upload and remove `LiveAction`s |
| UI | `Controller\FileDownloadController` | Private downloads |

## Endpoint security
Every upload, removal and download request will pass all of these, in this order:

1. **Behind the firewall.** The route belongs to the admin firewall and requires an authenticated user. No anonymous or public upload route will exist.
2. **CSRF protection.** Each state-changing request will carry a CSRF token that the server validates before reading the file into storage. Do not assume LiveComponent covers this: its built-in protection varies by version (unverified).
3. **Voter check.** The host component rebuilds the schema, finds the field by key, refuses it if hidden or disabled, reloads the object through the scoped query, and asks `Authorizer` (a Symfony voter) whether this user may change or read that field on that object. Create pages check the create ability.

A failed check stores nothing. Rate limiting is advised.

Uploads and removals will run as `LiveAction`s, so the host is already there. The download controller is outside a component and needs the same lookup: a `FileTargetResolver` port in Form (**proposed**), implemented by hosts, will resolve a reference to its field and object. Without a resolver it will refuse.

## File rules
- Type will be detected from content on the server and matched against an allowlist; the extension will be derived from it. Browser-declared type and `accept` are hints only.
- Size and count limits will be enforced on the server, within PHP's own limits.
- Stored names will be generated. The original name is kept as data and escaped on output.
- Storage is private and outside the web root by default; public visibility is explicit. SVG and HTML are refused unless explicitly allowed.
- The browser will only hold references. It cannot supply a path. A `TemporaryFile` is bound to the user, component and field; a `StoredFile` must belong to the current object.

## Flow
Upload stores a temporary file at once, so it survives a validation error. A valid submit promotes it exactly once. Replaced files are deleted only after the object is saved. A console command will purge expired temporary files.

## Invariants
`UploadPolicy` will throw unless `0 <= minFiles <= maxFiles`, `maxFiles` is at least 1 (exactly 1 when not multiple), the maximum size is positive and within the hard maximum, and the type allowlist is not empty. `FileStorage` will return a `TemporaryFile` on upload and turn it into a `StoredFile` on promotion; an expired file or a wrong owner binding is refused.

## Usage
```php
FileUpload::make('contract')
    ->acceptedFileTypes(['application/pdf'])
    ->maxSize(10240) // kilobytes
    ->directory('contracts')
    ->downloadable();

FileUpload::make('gallery')->image()->multiple()->maxFiles(8);
```

## Differences and gaps
- Tampering protection is always on, not optional.
- Keeping client file names on disk is dropped.
- Image editor, avatar cropping, client resize and EXIF handling are deferred (`ux-cropperjs`). Thumbnails would use `liip/imagine-bundle`.
- Drag reordering, paste, media previews and parallel or resumable uploads are deferred. `ux-upload` is experimental and stays behind `FileStorage`; its endpoint must meet the same three checks (unverified). `ux-dropzone` is optional.
- Custom save, delete and URL callbacks are replaced by `FileStorage` adapters.
- Virus scanning is not designed.
- Spike: a file survives a validation error and is stored once.
