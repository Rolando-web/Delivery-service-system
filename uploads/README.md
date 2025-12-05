# Uploads Directory

This directory stores uploaded files such as:
- Service images
- User avatars
- Receipt attachments
- Other delivery-related documents

## Security Notes

- This folder should have write permissions (755)
- Add .htaccess to prevent direct access to sensitive files
- Validate file types before upload
- Limit file sizes
- Store file paths in database, not actual files in database

## File Structure

```
uploads/
├── services/        # Service images
├── receipts/        # Generated receipts
├── attachments/     # User uploaded files
└── temp/           # Temporary uploads
```

## Permissions

Linux/Mac:
```bash
chmod 755 uploads/
chmod 755 uploads/services/
chmod 755 uploads/receipts/
chmod 755 uploads/attachments/
```

Windows:
- Ensure IIS_IUSRS or IUSR has write access
- Right-click folder → Properties → Security
